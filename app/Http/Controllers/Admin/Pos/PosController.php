<?php

namespace App\Http\Controllers\Admin\Pos;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Order;
use App\Models\PosHold;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\Inventory\InventoryException;
use App\Services\Inventory\InventoryService;
use App\Services\Pos\PosException;
use App\Services\Pos\PosSaleService;
use App\Support\Clock;
use App\Support\Money;
use App\Support\ProductCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * POS Terminal (Phase 13) — shift gate, product search / grid, cart checkout (split tender),
 * held sales, and the 80mm receipt.
 */
class PosController extends Controller
{
    /** The signed-in staff member's open shift, if any. */
    private function openShiftFor(int $userId): ?PosShift
    {
        return PosShift::query()
            ->where('user_id', $userId)
            ->where('status', PosShift::STATUS_OPEN)
            ->latest('id')
            ->first();
    }

    /* ------------------------------------------------------------------ terminal */

    public function index(Request $request): View
    {
        $user = auth('admin')->user();
        $shift = $this->openShiftFor($user->id);

        if (! $shift) {
            $warehouses = Warehouse::query()->where('is_active', true)->where('type', '!=', 'hub')->orderByDesc('is_default')->orderBy('name')->get();
            $configured = (int) Setting::get('pos_default_warehouse_id', 0);
            $defaultWarehouseId = $warehouses->firstWhere('id', $configured)?->id
                ?? Warehouse::defaultWarehouse()?->id
                ?? $warehouses->first()?->id;

            return view('admin.pos.open-shift', [
                'warehouses' => $warehouses,
                'defaultWarehouseId' => $defaultWarehouseId,
            ]);
        }

        $shift->load(['warehouse', 'user']);
        $warehouse = $shift->warehouse;

        // Category chips: active categories that actually hold active products.
        $counts = Product::query()->active()->selectRaw('category_id, COUNT(*) as c')->groupBy('category_id')->pluck('c', 'category_id');
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->filter(fn (Category $c) => (int) ($counts[$c->id] ?? 0) > 0)
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'count' => (int) $counts[$c->id]])
            ->values();

        $boot = $this->productRows((int) $warehouse->id, null, '');

        // Phase 21 — sales staff for the "Sold by" picker; default = the cashier's linked employee.
        $staffRows = Employee::query()
            ->activeSalesStaff()
            ->orderBy('name')
            ->get(['id', 'name', 'employee_code', 'warehouse_id', 'user_id']);
        $defaultSoldBy = $staffRows->firstWhere('user_id', $user->id)?->id;

        return view('admin.pos.terminal', [
            'shift' => $shift,
            'warehouse' => $warehouse,
            'categories' => $categories,
            'boot' => [
                'shift' => [
                    'id' => $shift->id,
                    'shift_no' => $shift->shift_no,
                    'warehouse_id' => $warehouse->id,
                    'warehouse_name' => $warehouse->name,
                    'cashier' => $user->name,
                ],
                'products' => $boot['rows'],
                'staff' => $staffRows->map(fn (Employee $e) => [
                    'id' => $e->id,
                    'name' => $e->name,
                    'code' => $e->employee_code,
                ])->values(),
                'soldByDefault' => $defaultSoldBy,
                'discountMaxPercent' => (float) Setting::get('pos_discount_max_percent', '0'),
                'allowNegative' => (string) Setting::get('pos_allow_negative_stock', '0') === '1',
                'autoPrint' => (string) Setting::get('pos_auto_print', '0') === '1',
                'currency' => Money::jsConfig(),
                'urls' => [
                    'products' => route('admin.pos.products'),
                    'customers' => route('admin.pos.customers'),
                    'sale' => route('admin.pos.sale.complete'),
                    'holds' => route('admin.pos.holds'),
                    'receipt' => route('admin.pos.receipt', ['order' => '__ORDER__']),
                ],
            ],
        ]);
    }

    /* ------------------------------------------------------------------ shift gate */

    public function openShift(Request $request, PosSaleService $pos): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer'],
            'opening_cash' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        try {
            $shift = $pos->openShift((int) auth('admin')->id(), (int) $data['warehouse_id'], $data['opening_cash'] ?? 0);
        } catch (PosException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('pos.shift.opened', auth('admin')->id(), ['shift' => $shift->shift_no, 'opening_cash' => (float) $shift->opening_cash]);

        return redirect()->route('admin.pos.terminal')->with('success', 'Shift '.$shift->shift_no.' opened — start selling.');
    }

    public function closeShift(Request $request, PosSaleService $pos): RedirectResponse
    {
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'counted_cash.required' => 'Count the cash in the drawer and enter the total.',
        ]);

        $user = auth('admin')->user();
        $shift = $this->openShiftFor($user->id);
        if (! $shift) {
            return back()->with('error', 'You have no open shift to close.');
        }

        try {
            $closed = $pos->closeShift($shift, $data['counted_cash'], $data['note'] ?? null);
        } catch (PosException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('pos.shift.closed', $user->id, [
            'shift' => $closed->shift_no,
            'expected' => (float) $closed->expected_cash,
            'counted' => (float) $closed->counted_cash,
            'difference' => (float) $closed->difference,
        ]);

        return redirect()->route('admin.pos.shifts.show', $closed->id)
            ->with('success', 'Shift '.$closed->shift_no.' closed — expected '.Money::format($closed->expected_cash).', counted '.Money::format($closed->counted_cash).', difference '.Money::format($closed->difference).'.');
    }

    /* ------------------------------------------------------------------ catalogue JSON */

    public function products(Request $request): JsonResponse
    {
        $shift = $this->openShiftFor((int) auth('admin')->id());
        if (! $shift) {
            return response()->json(['ok' => false, 'message' => 'No open shift — open a shift first.'], 409);
        }

        $q = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category_id') ?: null;

        $rows = $this->productRows((int) $shift->warehouse_id, $categoryId, $q);
        $rows['ok'] = true;

        return response()->json($rows);
    }

    public function customers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['ok' => true, 'customers' => []]);
        }

        $customers = User::query()
            ->where(function ($x) use ($q) {
                $x->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%');
            })
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'email', 'phone']);

        return response()->json([
            'ok' => true,
            'customers' => $customers->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'phone' => (string) ($u->phone ?? ''),
                'email' => (string) ($u->email ?? ''),
            ])->values(),
        ]);
    }

    /* ------------------------------------------------------------------ checkout */

    public function completeSale(Request $request, PosSaleService $pos): JsonResponse
    {
        $user = auth('admin')->user();
        $shift = $this->openShiftFor($user->id);
        if (! $shift) {
            return response()->json(['ok' => false, 'message' => 'No open shift — open a shift first.'], 409);
        }

        $validator = Validator::make($request->all(), [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:120'],
            'user_id' => ['nullable', 'integer'],
            'discount_type' => ['nullable', 'in:fixed,percent'],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'note' => ['nullable', 'string', 'max:500'],
            'sold_by' => ['nullable', 'integer'],
            'tenders' => ['nullable', 'array'],
            'tenders.*.method' => ['required_with:tenders', 'in:cash,bkash,card,bank'],
            'tenders.*.amount' => ['required_with:tenders', 'numeric', 'min:0', 'max:99999999'],
            'tenders.*.reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $result = $pos->complete($shift, $validator->validated(), $user);
        } catch (PosException|InventoryException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $order = $result['order'];

        ActivityLog::log('pos.sale.completed', $user->id, [
            'order_no' => $order->order_no,
            'total' => (float) $order->total,
            'shift' => $shift->shift_no,
        ]);

        return response()->json([
            'ok' => true,
            'order_no' => $order->order_no,
            'order_id' => $order->id,
            'total' => (float) $order->total,
            'change' => $result['change'],
            'receipt_url' => route('admin.pos.receipt', ['order' => $order->order_no]),
            'sale_url' => route('admin.pos.sales.show', ['order' => $order->order_no]),
            'auto_print' => (string) Setting::get('pos_auto_print', '0') === '1',
        ]);
    }

    /* ------------------------------------------------------------------ held sales */

    public function holds(): JsonResponse
    {
        $user = auth('admin')->user();
        $shift = $this->openShiftFor($user->id);
        if (! $shift) {
            return response()->json(['ok' => false, 'message' => 'No open shift.'], 409);
        }

        $holds = PosHold::query()
            ->where('user_id', $user->id)
            ->where('warehouse_id', $shift->warehouse_id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'ok' => true,
            'holds' => $holds->map(fn (PosHold $h) => [
                'id' => $h->id,
                'label' => $h->label,
                'items' => $h->itemCount(),
                'payload' => $h->payload,
                'at' => Clock::display($h->created_at, 'd M, h:i A'),
            ])->values(),
        ]);
    }

    public function holdStore(Request $request): JsonResponse
    {
        $user = auth('admin')->user();
        $shift = $this->openShiftFor($user->id);
        if (! $shift) {
            return response()->json(['ok' => false, 'message' => 'No open shift.'], 409);
        }

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'payload' => ['required', 'array'],
        ]);

        $label = trim((string) ($data['label'] ?? ''));

        $hold = PosHold::query()->create([
            'warehouse_id' => $shift->warehouse_id,
            'user_id' => $user->id,
            'label' => $label !== '' ? $label : 'Held sale',
            'payload' => $data['payload'],
        ]);

        return response()->json(['ok' => true, 'hold' => ['id' => $hold->id, 'label' => $hold->label]]);
    }

    public function holdDestroy(PosHold $hold): JsonResponse
    {
        if ((int) $hold->user_id !== (int) auth('admin')->id()) {
            return response()->json(['ok' => false, 'message' => 'That held sale belongs to another cashier.'], 403);
        }

        $hold->delete();

        return response()->json(['ok' => true]);
    }

    /* ------------------------------------------------------------------ receipt */

    public function receipt(Order $order): View
    {
        abort_unless($order->channel === Order::CHANNEL_POS, 404);

        $order->load(['items', 'payments', 'warehouse', 'creator', 'posShift']);

        return view('admin.pos.receipt', [
            'order' => $order,
            'headerLines' => $this->lines(Setting::get('pos_receipt_header', '')),
            'footerText' => (string) Setting::get('pos_receipt_footer', ''),
            'returnPolicy' => (string) Setting::get('pos_return_policy', ''),
            'autoPrint' => (string) Setting::get('pos_auto_print', '0') === '1',
            'hotline' => (string) Setting::get('hotline', ''),
        ]);
    }

    /** @return string[] */
    private function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []), fn ($l) => $l !== ''));
    }

    /* ------------------------------------------------------------------ catalogue rows */

    /**
     * Products for the POS grid / search: active products with their sellable stock —
     * the total across every active warehouse (the shift warehouse first, then other
     * company warehouses, then vendor hubs — the same order PosSaleService draws stock).
     * Exact barcode (scanner) or SKU (UT-00036 / 36) match is listed first and flagged in exact_id.
     *
     * @return array{rows: array<int, array<string, mixed>>, exact_id: ?int}
     */
    private function productRows(int $warehouseId, ?int $categoryId, string $q): array
    {
        $exactId = null;

        if ($q !== '') {
            $skuId = preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m) ? (int) $m[1] : 0;
            $exact = Product::query()->active()
                ->where(function ($x) use ($q, $skuId) {
                    $x->where('barcode', $q);
                    if ($skuId > 0) {
                        $x->orWhere('products.id', $skuId);
                    }
                })
                ->orderByRaw('barcode = ? desc', [$q])
                ->first(['id']);
            $exactId = $exact?->id;
        }

        $query = Product::query()->active()->with(['brand:id,name', 'category:id,slug', 'coverImage']);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($q !== '') {
            $query->where(function ($x) use ($q) {
                $x->where('name', 'like', '%'.$q.'%')
                    ->orWhere('model_number', 'like', '%'.$q.'%')
                    ->orWhere('serial_number', 'like', '%'.$q.'%')
                    ->orWhere('barcode', 'like', '%'.$q.'%');
                if (preg_match('/^(?:UT-)?0*(\d+)$/i', $q, $m)) {
                    $x->orWhere('products.id', (int) $m[1]);
                }
            });
        }

        $products = $query
            ->orderByRaw('products.id = ? desc', [(int) ($exactId ?? 0)])
            ->orderBy('name')
            ->limit(300)
            ->get();

        $stock = app(InventoryService::class)->posStockTotals($products->pluck('id')->all());

        $rows = $products->map(function (Product $p) use ($stock): array {
            $qty = max(0, (int) ($stock[$p->id] ?? 0));

            return [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'sku' => $p->sku(),
                'barcode' => $p->barcode,
                'model' => $p->model_number,
                'brand' => $p->brand?->name,
                'category_id' => $p->category_id,
                'image' => $p->imageUrl('thumb'),
                'tone' => ProductCard::tone($p),
                'mode' => ProductCard::mode($p),
                'stock' => $qty,
            ];
        })->values()->all();

        return ['rows' => $rows, 'exact_id' => $exactId];
    }
}
