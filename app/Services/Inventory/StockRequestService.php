<?php

namespace App\Services\Inventory;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockRequest;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Notifications\StockRequestEvent;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * StockRequestService (Phase 20) — inter-branch stock requests.
 *
 *   pending  → approved   (reviewer may approve less than requested; 0 = can't supply that line)
 *   pending  → rejected   (reason required)
 *   approved → dispatched (stock leaves the source branch: transfer_out movements, avg_cost snapshot)
 *   dispatched → received (stock arrives at the requesting branch: transfer_in movements)
 *   pending / approved → cancelled (no stock has moved yet)
 *
 * Every step logs an activity row and notifies the people on the other side (database notifications,
 * read in the admin notification centre).
 */
class StockRequestService
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    /**
     * @param  array{from_warehouse_id: int, to_warehouse_id: int, priority?: ?string, needed_by?: ?string, note?: ?string}  $data
     * @param  array<int, array{product_id: int, quantity: int|string}>  $items
     */
    public function create(array $data, array $items, ?int $actorId = null): StockRequest
    {
        $from = Warehouse::query()->find((int) ($data['from_warehouse_id'] ?? 0));
        $to = Warehouse::query()->find((int) ($data['to_warehouse_id'] ?? 0));

        if (! $from || ! $to) {
            throw new InventoryException('Pick both the requesting branch and the branch that will send the stock.');
        }
        if ((int) $from->id === (int) $to->id) {
            throw new InventoryException('The source branch and the requesting branch must be two different locations.');
        }
        foreach ([$from, $to] as $w) {
            if (! $w->is_active) {
                throw new InventoryException($w->name.' is inactive — pick an active branch.');
            }
            if ($w->isHub()) {
                throw new InventoryException('Stock requests are between your own branches (central, branch, showroom) — vendor hubs are replenished from Stock Transfers.');
            }
        }

        $clean = $this->cleanItems($items);
        $priority = in_array($data['priority'] ?? 'normal', array_keys(StockRequest::PRIORITIES), true) ? $data['priority'] : 'normal';

        $request = DB::transaction(function () use ($from, $to, $priority, $data, $clean, $actorId): StockRequest {
            $req = StockRequest::query()->create([
                'request_no' => $this->nextNumber(),
                'from_warehouse_id' => $from->id,
                'to_warehouse_id' => $to->id,
                'priority' => $priority,
                'needed_by' => $data['needed_by'] ?? null,
                'note' => ($data['note'] ?? null) !== null && trim((string) $data['note']) !== '' ? trim((string) $data['note']) : null,
                'status' => StockRequest::STATUS_PENDING,
                'requested_by' => $actorId,
            ]);

            $req->items()->createMany($clean);

            return $req->refresh();
        });

        $request->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.created', $actorId, [
            'request_no' => $request->request_no, 'from' => $from->code, 'to' => $to->code,
            'lines' => $request->items->count(), 'units' => $request->unitsRequested(),
        ]);

        // The fulfilling branch reviews it: its manager + every admin who can manage branches.
        $this->notify($request, StockRequestEvent::CREATED, array_merge([$from->manager_id], $this->usersWithPermission('branch.manage')), null, $actorId);

        return $request;
    }

    /**
     * Approve a pending request — per line the reviewer posts the approved quantity
     * (missing value = approve the full requested quantity, 0 = cannot supply that line).
     *
     * @param  array<int|string, int|string|null>  $approvedQty  [item_id => approved qty]
     */
    public function approve(StockRequest $stockRequest, array $approvedQty = [], ?string $note = null, ?int $actorId = null): StockRequest
    {
        $note = $note !== null ? trim($note) : null;

        $req = DB::transaction(function () use ($stockRequest, $approvedQty, $note, $actorId): StockRequest {
            $req = StockRequest::query()->whereKey($stockRequest->id)->lockForUpdate()->firstOrFail();

            if ($req->status !== StockRequest::STATUS_PENDING) {
                throw new InventoryException('Only pending requests can be approved — '.$req->request_no.' is '.$req->statusLabel().'.');
            }

            $req->load('items.product');

            $total = 0;
            foreach ($req->items as $item) {
                $raw = $approvedQty[$item->id] ?? null;

                if ($raw === null || $raw === '') {
                    $qty = (int) $item->quantity;
                } else {
                    if (! is_numeric($raw) || (float) $raw != (int) $raw) {
                        throw new InventoryException('Approved quantities must be whole numbers.');
                    }
                    $qty = (int) $raw;
                }

                if ($qty < 0) {
                    throw new InventoryException('Approved quantity cannot be negative.');
                }
                if ($qty > (int) $item->quantity) {
                    $name = $item->product?->name ?? 'product #'.$item->product_id;
                    throw new InventoryException('Approved quantity for '.Str::limit($name, 50).' cannot be more than requested ('.$item->quantity.').');
                }

                $item->approved_quantity = $qty;
                $item->save();
                $total += $qty;
            }

            if ($total < 1) {
                throw new InventoryException('Approve at least one line with a quantity above zero — or reject the request instead.');
            }

            $req->status = StockRequest::STATUS_APPROVED;
            $req->reviewed_by = $actorId;
            $req->reviewed_at = now();
            $req->review_note = $note !== '' ? Str::limit($note, 1000, '') : null;
            $req->save();

            return $req->refresh();
        });

        $req->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.approved', $actorId, [
            'request_no' => $req->request_no, 'approved' => $req->unitsApproved(), 'requested' => $req->unitsRequested(),
        ]);

        $this->notify($req, StockRequestEvent::APPROVED, [$req->requested_by, $req->toWarehouse?->manager_id], $note, $actorId);

        return $req;
    }

    public function reject(StockRequest $stockRequest, string $reason, ?int $actorId = null): StockRequest
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new InventoryException('Give a short reason for rejecting this request.');
        }

        $req = DB::transaction(function () use ($stockRequest, $reason, $actorId): StockRequest {
            $req = StockRequest::query()->whereKey($stockRequest->id)->lockForUpdate()->firstOrFail();

            if ($req->status !== StockRequest::STATUS_PENDING) {
                throw new InventoryException('Only pending requests can be rejected — '.$req->request_no.' is '.$req->statusLabel().'.');
            }

            $req->status = StockRequest::STATUS_REJECTED;
            $req->reviewed_by = $actorId;
            $req->reviewed_at = now();
            $req->review_note = Str::limit($reason, 1000, '');
            $req->save();

            return $req->refresh();
        });

        $req->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.rejected', $actorId, ['request_no' => $req->request_no]);

        $this->notify($req, StockRequestEvent::REJECTED, [$req->requested_by, $req->toWarehouse?->manager_id], $reason, $actorId);

        return $req;
    }

    /** approved → dispatched: stock leaves the source branch (transfer_out), avg_cost is snapshotted per line. */
    public function dispatch(StockRequest $stockRequest, ?int $actorId = null): StockRequest
    {
        $req = DB::transaction(function () use ($stockRequest, $actorId): StockRequest {
            $req = StockRequest::query()->whereKey($stockRequest->id)->lockForUpdate()->firstOrFail();

            if ($req->status !== StockRequest::STATUS_APPROVED) {
                throw new InventoryException('Only approved requests can be dispatched — '.$req->request_no.' is '.$req->statusLabel().'.');
            }

            $req->load(['items.product']);
            $from = Warehouse::query()->findOrFail($req->from_warehouse_id);
            $to = Warehouse::query()->findOrFail($req->to_warehouse_id);

            $lines = $req->items->filter(fn ($i) => (int) $i->approved_quantity > 0);
            if ($lines->isEmpty()) {
                throw new InventoryException('Nothing to dispatch — no line has an approved quantity above zero.');
            }

            foreach ($lines as $item) {
                $qty = (int) $item->approved_quantity;

                $avg = WarehouseStock::query()
                    ->where('warehouse_id', $from->id)
                    ->where('product_id', $item->product_id)
                    ->when($item->variant_id === null, fn ($w) => $w->whereNull('variant_id'), fn ($w) => $w->where('variant_id', $item->variant_id))
                    ->value('avg_cost');

                $this->inventory->apply($from, $item->product_id, -$qty, 'transfer_out', [
                    'variant_id' => $item->variant_id,
                    'reference_type' => 'stock_request',
                    'reference_id' => $req->id,
                    'note' => 'Stock request '.$req->request_no.' → '.$to->name,
                    'user_id' => $actorId,
                ]);

                $item->dispatched_quantity = $qty;
                $item->unit_cost = $avg !== null ? round((float) $avg, 2) : null;
                $item->save();
            }

            $req->status = StockRequest::STATUS_DISPATCHED;
            $req->dispatched_by = $actorId;
            $req->dispatched_at = now();
            $req->save();

            return $req->refresh();
        });

        $req->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.dispatched', $actorId, [
            'request_no' => $req->request_no, 'units' => $req->unitsDispatched(),
        ]);

        $this->notify($req, StockRequestEvent::DISPATCHED, [$req->requested_by, $req->toWarehouse?->manager_id], null, $actorId);

        return $req;
    }

    /** dispatched → received: stock arrives at the requesting branch (transfer_in at the snapshotted cost). */
    public function receive(StockRequest $stockRequest, ?int $actorId = null): StockRequest
    {
        $req = DB::transaction(function () use ($stockRequest, $actorId): StockRequest {
            $req = StockRequest::query()->whereKey($stockRequest->id)->lockForUpdate()->firstOrFail();

            if ($req->status !== StockRequest::STATUS_DISPATCHED) {
                throw new InventoryException('Only dispatched requests can be received — '.$req->request_no.' is '.$req->statusLabel().'.');
            }

            $req->load(['items.product']);
            $from = Warehouse::query()->findOrFail($req->from_warehouse_id);
            $to = Warehouse::query()->findOrFail($req->to_warehouse_id);

            foreach ($req->items as $item) {
                $qty = (int) $item->dispatched_quantity;

                if ($qty > 0) {
                    $this->inventory->apply($to, $item->product_id, $qty, 'transfer_in', [
                        'variant_id' => $item->variant_id,
                        'unit_cost' => $item->unit_cost,
                        'reference_type' => 'stock_request',
                        'reference_id' => $req->id,
                        'note' => 'Stock request '.$req->request_no.' from '.$from->name,
                        'user_id' => $actorId,
                    ]);
                }

                $item->received_quantity = max(0, $qty);
                $item->save();
            }

            $req->status = StockRequest::STATUS_RECEIVED;
            $req->received_by = $actorId;
            $req->received_at = now();
            $req->save();

            return $req->refresh();
        });

        $req->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.received', $actorId, [
            'request_no' => $req->request_no, 'units' => $req->unitsReceived(),
        ]);

        $this->notify($req, StockRequestEvent::RECEIVED, [$req->requested_by, $req->fromWarehouse?->manager_id], null, $actorId);

        return $req;
    }

    /** Cancel a pending or approved request — stock has not moved yet. */
    public function cancel(StockRequest $stockRequest, ?string $note = null, ?int $actorId = null): StockRequest
    {
        $note = $note !== null ? trim($note) : null;

        $req = DB::transaction(function () use ($stockRequest, $note, $actorId): StockRequest {
            $req = StockRequest::query()->whereKey($stockRequest->id)->lockForUpdate()->firstOrFail();

            if ($req->status === StockRequest::STATUS_CANCELLED) {
                throw new InventoryException('This request is already cancelled.');
            }
            if ($req->status === StockRequest::STATUS_REJECTED) {
                throw new InventoryException('Rejected requests cannot be cancelled.');
            }
            if ($req->status === StockRequest::STATUS_RECEIVED) {
                throw new InventoryException('Received requests cannot be cancelled.');
            }
            if ($req->status === StockRequest::STATUS_DISPATCHED) {
                throw new InventoryException('Stock has already left the source branch — confirm receipt instead of cancelling.');
            }

            $req->status = StockRequest::STATUS_CANCELLED;
            $req->cancelled_by = $actorId;
            $req->cancelled_at = now();
            $req->cancel_note = $note !== '' ? Str::limit($note, 1000, '') : null;
            $req->save();

            return $req->refresh();
        });

        $req->load(['items', 'fromWarehouse', 'toWarehouse']);

        ActivityLog::log('stock_request.cancelled', $actorId, ['request_no' => $req->request_no]);

        $this->notify($req, StockRequestEvent::CANCELLED, [$req->requested_by, $req->fromWarehouse?->manager_id, $req->toWarehouse?->manager_id], $note, $actorId);

        return $req;
    }

    /* ------------------------------------------------------------------ internals */

    private function nextNumber(): string
    {
        $year = Clock::now()->year;
        $like = 'SR-'.$year.'-%';
        $last = StockRequest::query()->where('request_no', 'like', $like)->orderByDesc('request_no')->value('request_no');
        $seq = $last ? ((int) substr((string) $last, strrpos((string) $last, '-') + 1)) + 1 : 1;

        return sprintf('SR-%s-%05d', $year, $seq);
    }

    /**
     * @param  array<int, array{product_id: int|string, quantity: int|string}>  $items
     * @return array<int, array{product_id: int, variant_id: null, quantity: int}>
     */
    private function cleanItems(array $items): array
    {
        $clean = [];
        $seen = [];

        foreach ($items as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (int) ($line['quantity'] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            if ($qty < 1) {
                throw new InventoryException('Every line needs a quantity of at least 1.');
            }
            if (isset($seen[$productId])) {
                throw new InventoryException('The same product is listed twice — combine it into one line.');
            }
            $seen[$productId] = true;
            $clean[] = ['product_id' => $productId, 'variant_id' => null, 'quantity' => $qty];
        }

        if ($clean === []) {
            throw new InventoryException('Add at least one product line to the request.');
        }

        $existing = Product::withTrashed()->whereIn('id', array_column($clean, 'product_id'))->count();
        if ($existing !== count($clean)) {
            throw new InventoryException('One of the products no longer exists.');
        }

        return $clean;
    }

    /**
     * Database notification to the relevant people (actor + duplicates + inactive users left out).
     *
     * @param  array<int, mixed>  $userIds
     */
    private function notify(StockRequest $req, string $event, array $userIds, ?string $note, ?int $actorId): void
    {
        $ids = collect($userIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn ($id) => $id === (int) $actorId)
            ->values()
            ->all();

        if ($ids === []) {
            return;
        }

        $users = User::query()->whereIn('id', $ids)->where('is_active', true)->get();

        foreach ($users as $user) {
            try {
                $user->notify(new StockRequestEvent($req, $event, $note));
            } catch (\Throwable $e) {
                Log::warning('Stock request notification failed: '.$e->getMessage());
            }
        }
    }

    /** @return array<int, int> active admin-side users whose role holds the permission */
    private function usersWithPermission(string $key): array
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('role.permissions', fn ($q) => $q->where('permissions.key', $key))
            ->pluck('id')
            ->all();
    }
}
