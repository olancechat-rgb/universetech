<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Services\OrderStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Order Statuses (Phase 11A): CRUD for the order_statuses dictionary.
 * System statuses (pending, confirmed, …, returned) can be renamed, recoloured and paused,
 * but never deleted; custom statuses can be added and removed while unused.
 */
class OrderStatusController extends Controller
{
    /** Preset colour swatches offered in the forms. */
    public const PALETTE = ['#f59e0b', '#0ea5e9', '#6366f1', '#8b5cf6', '#ec4899', '#16a34a', '#dc2626', '#64748b'];

    public function __construct(private readonly OrderStatusService $statuses)
    {
    }

    public function index(): View
    {
        return view('admin.order-statuses', [
            'statuses' => OrderStatus::query()->orderBy('sort_order')->orderBy('id')->get(),
            'usage' => Order::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
            'groups' => OrderStatusService::GROUPS,
            'palette' => self::PALETTE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $key = $this->uniqueKey($validated['name']);

        OrderStatus::query()->create($validated + [
            'key' => $key,
            'is_default' => false,
            'is_system' => false,
        ]);

        return back()->with('success', 'Status "'.$validated['name'].'" created (key '.$key.').');
    }

    public function update(Request $request, OrderStatus $orderStatus): RedirectResponse
    {
        $validated = $this->validated($request);
        $orderStatus->update($validated);

        return back()->with('success', 'Status "'.$orderStatus->name.'" updated.');
    }

    public function toggle(OrderStatus $orderStatus): RedirectResponse
    {
        $orderStatus->update(['is_active' => ! $orderStatus->is_active]);

        return back()->with('success', '"'.$orderStatus->name.'" is now '.($orderStatus->is_active ? 'active' : 'paused').'.');
    }

    public function destroy(OrderStatus $orderStatus): RedirectResponse
    {
        if ($orderStatus->is_system) {
            return back()->with('error', 'System statuses cannot be deleted — pause "'.$orderStatus->name.'" instead.');
        }
        if (Order::query()->where('status', $orderStatus->key)->exists()) {
            return back()->with('error', '"'.$orderStatus->name.'" is used by existing orders — pause or rename it instead of deleting.');
        }

        $name = $orderStatus->name;
        $orderStatus->delete();

        return back()->with('success', 'Status "'.$name.'" deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'state_group' => ['required', 'string', Rule::in(array_keys(OrderStatusService::GROUPS))],
            'counts_as_sale' => ['nullable', 'boolean'],
            'notify_customer' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'color.regex' => 'Pick a colour in #rrggbb format (use the palette or the custom picker).',
        ]);

        $validated['name'] = trim($validated['name']);
        $validated['color'] = strtolower($validated['color']);
        $validated['counts_as_sale'] = $request->boolean('counts_as_sale');
        $validated['notify_customer'] = $request->boolean('notify_customer');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }

    /** name → snake_case key (editable once at creation, never changes afterwards). */
    private function uniqueKey(string $name): string
    {
        $base = trim(substr(Str::slug($name, '_'), 0, 30), '_');
        if ($base === '') {
            $base = 'status';
        }
        $key = $base;
        $i = 2;
        while (OrderStatus::query()->where('key', $key)->exists()) {
            $suffix = '_'.$i++;
            $key = substr($base, 0, 30 - strlen($suffix)).$suffix;
        }

        return $key;
    }
}
