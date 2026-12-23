<?php

namespace App\Services\Courier;

use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\CourierApiLog;
use App\Models\CourierConsignment;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Shipment;
use App\Services\Courier\Drivers\CourierDriver;
use App\Services\Courier\Drivers\PathaoDriver;
use App\Services\Courier\Drivers\RedxDriver;
use App\Services\Courier\Drivers\SteadfastDriver;
use App\Services\OrderStatusService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Phase 22B — Courier Management service.
 *
 * book()    → calls the courier driver (Pathao / Steadfast / RedX) or records a manual booking,
 *             stores a courier_consignments row, writes the order's Shipment row and can move
 *             the order to "Shipped" through the Order Status Engine (which also sends the
 *             order_shipped SMS / email).
 * sync()    → pulls the latest status from the courier API, normalizes it, updates the
 *             consignment + shipment and — when courier_auto_status is on — advances the order
 *             to Delivered / Returned (delivery triggers COD settlement, wallet credit, invoices
 *             and the order_delivered notification through the existing status hooks).
 * test()    → connection test from the courier config page.
 */
class CourierService
{
    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    public function driver(?Courier $courier): ?CourierDriver
    {
        if (! $courier || ! $courier->isApi()) {
            return null;
        }

        return match ($courier->driver) {
            'pathao' => new PathaoDriver(),
            'steadfast' => new SteadfastDriver(),
            'redx' => new RedxDriver(),
            default => null,
        };
    }

    /** @return Collection<int, Courier> */
    public function activeCouriers(): Collection
    {
        return Courier::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function autoStatusEnabled(): bool
    {
        return Setting::get('courier_auto_status', '1') === '1';
    }

    /**
     * Map a courier's raw status text to the normalized consignment status.
     */
    public static function normalizeStatus(?string $raw): string
    {
        $s = strtolower(trim((string) $raw));
        if ($s === '') {
            return CourierConsignment::STATUS_BOOKED;
        }
        if (preg_match('/return|\brto\b/', $s)) {
            return CourierConsignment::STATUS_RETURNED;
        }
        if (preg_match('/cancel/', $s)) {
            return CourierConsignment::STATUS_CANCELLED;
        }
        if (preg_match('/fail|damage|lost/', $s)) {
            return CourierConsignment::STATUS_FAILED;
        }
        if (preg_match('/approval_pending|approval pending/', $s)) {
            return CourierConsignment::STATUS_HOLD;
        }
        if (preg_match('/deliver/', $s)) {
            return CourierConsignment::STATUS_DELIVERED;
        }
        if (preg_match('/hold|review|unknown|exceptional/', $s)) {
            return CourierConsignment::STATUS_HOLD;
        }
        if (preg_match('/pick|transit|assign|dispatch|route|out for|shipped|received/', $s)) {
            return CourierConsignment::STATUS_IN_TRANSIT;
        }

        return CourierConsignment::STATUS_BOOKED;
    }

    /** Connection test — saves last_tested_* on the courier and writes an API log row. */
    public function test(Courier $courier): array
    {
        $driver = $this->driver($courier);
        if (! $driver) {
            return ['ok' => false, 'message' => 'This is a manual courier — there is no API to test. Configure the API couriers (Pathao, Steadfast, RedX) instead.'];
        }

        $t0 = microtime(true);
        try {
            $res = $driver->test($courier->creds(), $courier->mode);
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'message' => $e->getMessage()];
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);
        $ok = (bool) ($res['ok'] ?? false);
        $message = Str::limit((string) ($res['message'] ?? ''), 480, '');

        $this->writeLog($courier, 'test', null, $res['request'] ?? null, $res['response'] ?? null, $res['http_status'] ?? null, $ok, $ok ? null : $message, $ms);

        $courier->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $ok,
            'last_test_message' => $message,
        ])->save();

        return ['ok' => $ok, 'message' => $message ?: ($ok ? 'Connection OK.' : 'Connection failed.')];
    }

    /**
     * Book a parcel for an order.
     *
     * @param array{cod_amount?: float|string, weight?: float|string, note?: ?string, mark_shipped?: bool, tracking_code?: ?string, area_id?: ?string, area_name?: ?string, city_id?: ?string, zone_id?: ?string, delivery_type?: ?string} $options
     * @throws CourierException
     */
    public function book(Order $order, Courier $courier, array $options, ?int $actorId = null): CourierConsignment
    {
        $order->loadMissing(['items', 'shipment']);

        if ($order->channel === Order::CHANNEL_POS) {
            throw new CourierException('POS counter sales are handed over at the counter — courier booking is only for web orders.');
        }

        $badge = $this->statuses->badge($order->status);
        if (in_array($badge['state_group'], ['completed', 'cancelled'], true)) {
            throw new CourierException('Order '.$order->order_no.' is already '.strtolower($badge['name']).' — it cannot be booked with a courier.');
        }

        if (! $courier->is_active) {
            throw new CourierException($courier->name.' is inactive — activate it under Courier Management → Couriers first.');
        }

        $existing = CourierConsignment::query()->where('order_id', $order->id)->open()->first();
        if ($existing) {
            throw new CourierException('Order '.$order->order_no.' already has an open consignment ('.$existing->courier_name.' · '.$existing->trackingLabel().'). Sync or cancel it first.');
        }

        $cod = round(max(0, (float) ($options['cod_amount'] ?? 0)), 2);
        $weight = round(min(100, max(0.1, (float) ($options['weight'] ?? 0.5))), 2);
        $note = Str::limit(trim((string) ($options['note'] ?? '')), 180, '');
        $itemsText = $order->items->map(fn ($i) => $i->name.' ×'.$i->quantity)->implode(', ');
        $address = trim(implode(', ', array_filter([
            $order->ship_address, $order->ship_area, $order->ship_city, $order->ship_division, $order->ship_landmark,
        ])));

        $parcel = [
            'order_no' => $order->order_no,
            'recipient_name' => (string) $order->customer_name,
            'recipient_phone' => (string) $order->customer_phone,
            'recipient_address' => $address !== '' ? $address : (string) $order->ship_city,
            'cod_amount' => $cod,
            'weight' => $weight,
            'note' => $note,
            'item_description' => Str::limit($itemsText !== '' ? $itemsText : 'Order '.$order->order_no, 200, ''),
            'item_quantity' => max(1, (int) $order->items->sum('quantity')),
            'item_value' => (float) $order->total,
            'area_id' => $options['area_id'] ?? null,
            'area_name' => $options['area_name'] ?? null,
            'city_id' => $options['city_id'] ?? null,
            'zone_id' => $options['zone_id'] ?? null,
            'sender_name' => (string) Setting::get('courier_sender_name', 'Universe Tech'),
            'sender_phone' => (string) Setting::get('courier_sender_phone', '01711000001'),
            'sender_address' => (string) Setting::get('courier_sender_address', 'Dhaka'),
        ];

        $tracking = null;
        $consignmentId = null;
        $courierStatus = null;
        $request = null;
        $response = null;

        if ($courier->isApi()) {
            $driver = $this->driver($courier);
            if (! $driver) {
                throw new CourierException('No API driver is available for '.$courier->name.'.');
            }

            $t0 = microtime(true);
            try {
                $res = $driver->createParcel($courier->creds(), $courier->mode, $parcel);
            } catch (\Throwable $e) {
                $res = ['ok' => false, 'message' => $e->getMessage()];
            }
            $ms = (int) round((microtime(true) - $t0) * 1000);
            $ok = (bool) ($res['ok'] ?? false);
            $request = is_array($res['request'] ?? null) ? $res['request'] : $parcel;
            $response = is_array($res['response'] ?? null) ? $res['response'] : null;

            $this->writeLog($courier, 'create_order', $order->order_no, $request, $response, $res['http_status'] ?? null, $ok, $ok ? null : (string) ($res['message'] ?? ''), $ms);

            if (! $ok) {
                throw new CourierException('Courier booking failed: '.($res['message'] ?? 'Unknown error from '.$courier->name.'.'));
            }

            $tracking = isset($res['tracking_code']) && $res['tracking_code'] !== '' ? (string) $res['tracking_code'] : null;
            $consignmentId = isset($res['consignment_id']) && $res['consignment_id'] !== '' ? (string) $res['consignment_id'] : null;
            $courierStatus = isset($res['courier_status']) && $res['courier_status'] !== '' ? (string) $res['courier_status'] : null;
        } else {
            // manual courier — the admin records the receipt / tracking number from the counter
            $tracking = trim((string) ($options['tracking_code'] ?? '')) ?: null;
            $courierStatus = 'Booked manually';
            $request = ['action' => 'manual_booking', 'order_no' => $order->order_no, 'courier' => $courier->code, 'tracking_code' => $tracking];
        }

        $markShipped = (bool) ($options['mark_shipped'] ?? true);

        $consignment = DB::transaction(function () use ($order, $courier, $parcel, $cod, $weight, $note, $tracking, $consignmentId, $courierStatus, $request, $response, $actorId, $markShipped, $options) {
            $consignment = CourierConsignment::query()->create([
                'order_id' => $order->id,
                'courier_id' => $courier->id,
                'courier_code' => $courier->code,
                'courier_name' => $courier->name,
                'tracking_code' => $tracking,
                'consignment_id' => $consignmentId,
                'status' => CourierConsignment::STATUS_BOOKED,
                'courier_status' => $courierStatus,
                'recipient_name' => $parcel['recipient_name'],
                'recipient_phone' => $parcel['recipient_phone'],
                'recipient_address' => $parcel['recipient_address'],
                'cod_amount' => $cod,
                'weight' => $courier->isApi() ? $weight : null,
                'delivery_type' => isset($options['delivery_type']) && $options['delivery_type'] !== '' ? Str::limit((string) $options['delivery_type'], 28, '') : ($courier->isApi() ? ($courier->cred('delivery_type') ?? null) : null),
                'note' => $note !== '' ? $note : null,
                'request_payload' => $request,
                'response_payload' => $response,
                'booked_by' => $actorId,
                'booked_at' => now(),
                'last_synced_at' => $courier->isApi() ? now() : null,
            ]);

            // Keep the order's Shipment row in sync (admin Shipment panel + order_shipped message placeholders).
            $shipment = Shipment::query()->firstOrNew(['order_id' => $order->id]);
            $shipment->courier_name = Str::limit($courier->name, 78, '');
            $shipment->tracking_code = $tracking ?: $shipment->tracking_code ?: ('BOOK-'.$consignment->id);
            $shipment->status = 'in_transit';
            $shipment->shipped_at = $shipment->shipped_at ?? now();
            $shipment->save();

            // Optionally advance the order to Shipped (status engine → log + notification).
            if ($markShipped && $this->statuses->isActiveKey('shipped')) {
                $badge = $this->statuses->badge($order->status);
                if (in_array($badge['state_group'], ['pending', 'in_progress'], true) && $order->status !== 'shipped') {
                    try {
                        $this->statuses->change($order->fresh(), 'shipped', 'Courier booked — '.$courier->name.($tracking ? ' · '.$tracking : ''), 'admin', $actorId);
                    } catch (\Throwable $e) {
                        Log::warning('Courier booking could not move order to shipped: '.$e->getMessage());
                    }
                }
            }

            return $consignment;
        });

        ActivityLog::log('courier.consignment.booked', $actorId, [
            'order_no' => $order->order_no,
            'courier' => $courier->code,
            'tracking' => $tracking,
            'cod' => $cod,
            'consignment_id' => $consignment->id,
        ]);

        return $consignment->fresh();
    }

    /**
     * Pull the latest status from the courier API and apply it.
     *
     * @return array{ok: bool, changed: bool, message: string, status?: string, label?: string, raw?: string, order_advanced?: ?string}
     */
    public function sync(CourierConsignment $consignment, ?int $actorId = null): array
    {
        $consignment->loadMissing(['courier', 'order']);
        $courier = $consignment->courier;
        $order = $consignment->order;

        if (! $courier || ! $courier->isApi()) {
            return ['ok' => false, 'changed' => false, 'message' => 'Manual courier — update the status by hand using the Update status box.'];
        }
        if (! $consignment->isOpen()) {
            return ['ok' => false, 'changed' => false, 'message' => 'This consignment is already '.strtolower($consignment->statusLabel()).' — tracking is closed.'];
        }

        $driver = $this->driver($courier);
        if (! $driver) {
            return ['ok' => false, 'changed' => false, 'message' => 'No API driver is available for '.$courier->name.'.'];
        }

        $request = [
            'consignment_id' => $consignment->consignment_id,
            'tracking_code' => $consignment->tracking_code,
            'order_no' => $order?->order_no,
        ];

        $t0 = microtime(true);
        try {
            $res = $driver->track($courier->creds(), $courier->mode, $request);
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'message' => $e->getMessage()];
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);
        $ok = (bool) ($res['ok'] ?? false);
        $response = is_array($res['response'] ?? null) ? $res['response'] : null;

        $this->writeLog($courier, 'track', $order?->order_no, $request, $response, $res['http_status'] ?? null, $ok, $ok ? null : (string) ($res['message'] ?? ''), $ms);

        if (! $ok) {
            return ['ok' => false, 'changed' => false, 'message' => (string) ($res['message'] ?? 'Courier tracking failed.')];
        }

        $raw = trim((string) ($res['courier_status'] ?? ''));
        $normalized = self::normalizeStatus($raw);
        $old = (string) $consignment->status;
        $changed = $normalized !== $old;

        $consignment->courier_status = $raw !== '' ? Str::limit($raw, 95, '') : $consignment->courier_status;
        if ($response !== null) {
            $consignment->response_payload = $response;
        }
        $consignment->last_synced_at = now();
        if ($changed) {
            $consignment->status = $normalized;
            if ($normalized === CourierConsignment::STATUS_DELIVERED) {
                $consignment->delivered_at = now();
            }
        }
        $consignment->save();

        $advanced = null;
        if ($changed && $order) {
            $shipStatus = match ($normalized) {
                CourierConsignment::STATUS_DELIVERED => 'delivered',
                CourierConsignment::STATUS_RETURNED => 'returned',
                CourierConsignment::STATUS_CANCELLED => 'cancelled',
                CourierConsignment::STATUS_FAILED => 'failed',
                default => 'in_transit',
            };
            Shipment::query()->where('order_id', $order->id)->update(array_filter([
                'status' => $shipStatus,
                'delivered_at' => $normalized === CourierConsignment::STATUS_DELIVERED ? now() : null,
            ], fn ($v) => $v !== null));

            if ($this->autoStatusEnabled() && in_array($normalized, [CourierConsignment::STATUS_DELIVERED, CourierConsignment::STATUS_RETURNED], true)) {
                $badge = $this->statuses->badge($order->status);
                if (! in_array($badge['state_group'], ['completed', 'cancelled'], true) && $this->statuses->isActiveKey($normalized)) {
                    try {
                        $moved = $this->statuses->change($order->fresh(), $normalized, 'Courier '.$courier->name.' reports: '.($raw !== '' ? $raw : $normalized).' (auto-synced)', 'system', $actorId);
                        if ($moved) {
                            $advanced = $normalized;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Courier auto status change failed: '.$e->getMessage());
                    }
                }
            }
        }

        if ($changed) {
            ActivityLog::log('courier.consignment.synced', $actorId, [
                'consignment_id' => $consignment->id,
                'order_no' => $order?->order_no,
                'from' => $old,
                'to' => $consignment->status,
                'raw' => $raw,
                'order_advanced' => $advanced,
            ]);
        }

        $message = $changed
            ? 'Status updated: '.$consignment->statusLabel().($raw !== '' ? ' ('.$raw.')' : '').($advanced ? ' — order moved to '.$advanced.'.' : '.')
            : 'No change — the courier still reports '.($raw !== '' ? $raw : $consignment->statusLabel()).'.';

        return [
            'ok' => true,
            'changed' => $changed,
            'message' => $message,
            'status' => $consignment->status,
            'label' => $consignment->statusLabel(),
            'raw' => $raw,
            'order_advanced' => $advanced,
        ];
    }

    /**
     * Sync every open consignment of the API couriers.
     *
     * @return array{synced: int, changed: int, failed: int, errors: array<int, string>}
     */
    public function syncAll(?int $actorId = null): array
    {
        $items = CourierConsignment::query()->open()->with(['courier', 'order'])->orderBy('id')->get();
        $synced = 0;
        $changed = 0;
        $failed = 0;
        $errors = [];

        foreach ($items as $consignment) {
            if (! $consignment->courier || ! $consignment->courier->isApi()) {
                continue;
            }
            $synced++;
            try {
                $result = $this->sync($consignment, $actorId);
                if (! $result['ok']) {
                    $failed++;
                    $errors[] = ($consignment->order?->order_no ?? '#'.$consignment->id).': '.$result['message'];
                } elseif ($result['changed']) {
                    $changed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = ($consignment->order?->order_no ?? '#'.$consignment->id).': '.$e->getMessage();
            }
        }

        return ['synced' => $synced, 'changed' => $changed, 'failed' => $failed, 'errors' => $errors];
    }

    /** Manual courier: the admin moves the consignment status by hand. */
    public function updateManualStatus(CourierConsignment $consignment, string $status, ?string $note, ?int $actorId): CourierConsignment
    {
        $allowed = [
            CourierConsignment::STATUS_BOOKED, CourierConsignment::STATUS_IN_TRANSIT, CourierConsignment::STATUS_HOLD,
            CourierConsignment::STATUS_DELIVERED, CourierConsignment::STATUS_RETURNED, CourierConsignment::STATUS_CANCELLED,
        ];
        if (! in_array($status, $allowed, true)) {
            throw new CourierException('Choose a valid status for this consignment.');
        }

        $old = $consignment->status;
        $consignment->status = $status;
        $consignment->courier_status = 'Manual update'.($note ? ' — '.Str::limit($note, 70, '') : '');
        $consignment->last_synced_at = now();
        if ($status === CourierConsignment::STATUS_DELIVERED) {
            $consignment->delivered_at = $consignment->delivered_at ?? now();
        }
        if ($note) {
            $consignment->note = Str::limit(trim(($consignment->note ? $consignment->note.' · ' : '').$note), 480, '');
        }
        $consignment->save();

        $shipStatus = match ($status) {
            CourierConsignment::STATUS_DELIVERED => 'delivered',
            CourierConsignment::STATUS_RETURNED => 'returned',
            CourierConsignment::STATUS_CANCELLED => 'cancelled',
            CourierConsignment::STATUS_FAILED => 'failed',
            default => 'in_transit',
        };
        $data = ['status' => $shipStatus];
        if ($status === CourierConsignment::STATUS_DELIVERED) {
            $data['delivered_at'] = now();
        }
        Shipment::query()->where('order_id', $consignment->order_id)->update($data);

        // Same courtesy as the API sync: with auto status on, marking the parcel Delivered / Returned
        // by hand moves the order too (status engine → COD settlement, wallet, notifications).
        $advanced = null;
        if ($this->autoStatusEnabled() && in_array($status, [CourierConsignment::STATUS_DELIVERED, CourierConsignment::STATUS_RETURNED], true)) {
            $order = $consignment->order;
            if ($order) {
                $badge = $this->statuses->badge($order->status);
                if (! in_array($badge['state_group'], ['completed', 'cancelled'], true) && $this->statuses->isActiveKey($status)) {
                    try {
                        $moved = $this->statuses->change($order->fresh(), $status, 'Courier '.$consignment->courier_name.' reported '.$status.' (manual update)', 'system', $actorId);
                        if ($moved) {
                            $advanced = $status;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Courier manual status change could not move order: '.$e->getMessage());
                    }
                }
            }
        }

        ActivityLog::log('courier.consignment.status', $actorId, [
            'consignment_id' => $consignment->id,
            'from' => $old,
            'to' => $status,
            'note' => $note,
            'order_advanced' => $advanced,
        ]);

        return $consignment->fresh();
    }

    /** Cancel an open consignment locally (the courier booking, if any, is not cancelled upstream). */
    public function cancel(CourierConsignment $consignment, ?int $actorId = null): CourierConsignment
    {
        if (! $consignment->isOpen()) {
            throw new CourierException('Only open consignments (booked / in transit / on hold) can be cancelled — this one is '.strtolower($consignment->statusLabel()).'.');
        }

        $old = $consignment->status;
        $consignment->status = CourierConsignment::STATUS_CANCELLED;
        $consignment->courier_status = Str::limit('Cancelled from admin'.($consignment->courier_status ? ' (was '.$consignment->courier_status.')' : ''), 95, '');
        $consignment->last_synced_at = now();
        $consignment->save();

        Shipment::query()->where('order_id', $consignment->order_id)->where('status', 'in_transit')->update(['status' => 'cancelled']);

        ActivityLog::log('courier.consignment.cancelled', $actorId, [
            'consignment_id' => $consignment->id,
            'from' => $old,
        ]);

        return $consignment->fresh();
    }

    private function writeLog(Courier $courier, string $action, ?string $orderNo, mixed $request, mixed $response, ?int $httpStatus, bool $ok, ?string $error, int $durationMs): void
    {
        try {
            CourierApiLog::query()->create([
                'courier_id' => $courier->id,
                'courier_code' => $courier->code,
                'action' => $action,
                'order_no' => $orderNo,
                'request' => is_array($request) ? $request : null,
                'response' => is_array($response) ? $response : null,
                'http_status' => $httpStatus,
                'ok' => $ok,
                'error' => $error !== null && $error !== '' ? Str::limit($error, 480, '') : null,
                'duration_ms' => $durationMs,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Courier API log failed: '.$e->getMessage());
        }
    }
}
