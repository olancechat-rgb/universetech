<?php

namespace App\Http\Controllers\Admin\Courier;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\CourierApiLog;
use App\Models\CourierConsignment;
use App\Models\Setting;
use App\Services\Courier\CourierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Phase 22B — Courier Management: the list of Bangladesh couriers (Pathao, Steadfast, RedX
 * API drivers + manual couriers), their API configuration, connection tests and the
 * platform-wide booking defaults.
 */
class CourierController extends Controller
{
    public function index(): View
    {
        $couriers = Courier::query()
            ->withCount(['consignments as open_consignments_count' => fn ($q) => $q->open()])
            ->withCount('consignments')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $statusCounts = CourierConsignment::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        return view('admin.couriers.index', [
            'couriers' => $couriers,
            'openTotal' => (int) $statusCounts->only(CourierConsignment::OPEN_STATUSES)->sum(),
            'deliveredTotal' => (int) ($statusCounts[CourierConsignment::STATUS_DELIVERED] ?? 0),
            'returnedTotal' => (int) ($statusCounts[CourierConsignment::STATUS_RETURNED] ?? 0),
            'totalConsignments' => (int) $statusCounts->sum(),
            'autoStatus' => Setting::get('courier_auto_status', '1') === '1',
            'senderName' => (string) Setting::get('courier_sender_name', ''),
            'senderPhone' => (string) Setting::get('courier_sender_phone', ''),
            'senderAddress' => (string) Setting::get('courier_sender_address', ''),
            'lastLogs' => CourierApiLog::query()->latest('id')->limit(6)->get(),
        ]);
    }

    /** Add a custom manual courier (e.g. a local delivery service that has no API). */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Give the courier a name.',
        ]);

        $base = Str::slug($data['name'], '_') ?: 'courier';
        $code = Str::limit($base, 24, '');
        $n = 2;
        while (Courier::query()->where('code', $code)->exists()) {
            $code = Str::limit($base, 22, '').'_'.$n++;
        }

        $courier = Courier::query()->create([
            'code' => $code,
            'name' => $data['name'],
            'type' => Courier::TYPE_MANUAL,
            'driver' => null,
            'description' => $data['description'] ?? 'Manual courier — record the receipt / tracking number from the counter by hand.',
            'note' => $data['note'] ?? null,
            'is_active' => true,
            'sort_order' => (int) (Courier::query()->max('sort_order') + 1),
        ]);

        ActivityLog::log('courier.created', auth('admin')->id(), ['courier_id' => $courier->id, 'code' => $courier->code], $request->ip());

        return redirect()->route('admin.couriers.index')->with('success', $courier->name.' added as a manual courier — you can now book parcels with it from any order.');
    }

    public function edit(Courier $courier): View
    {
        $driver = app(CourierService::class)->driver($courier);

        return view('admin.couriers.form', [
            'courier' => $courier,
            'fields' => $driver ? $driver->fields() : [],
        ]);
    }

    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'mode' => ['nullable', 'in:sandbox,live'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'credentials' => ['nullable', 'array'],
        ], [
            'name.required' => 'The courier name is required.',
        ]);

        $driver = app(CourierService::class)->driver($courier);
        $credentials = $courier->creds();

        if ($driver) {
            $posted = (array) ($request->input('credentials') ?? []);
            foreach ($driver->fields() as $field) {
                $key = $field['key'];
                $isSecret = ($field['type'] ?? 'text') === 'secret';
                if (! array_key_exists($key, $posted)) {
                    continue;
                }
                $value = is_string($posted[$key]) ? trim($posted[$key]) : (string) $posted[$key];

                if ($isSecret) {
                    // blank secret input = keep the saved value (never echoed back to the page)
                    if ($value === '') {
                        continue;
                    }
                    $credentials[$key] = $value;
                } else {
                    if ($value === '' && isset($field['default']) && ($key === 'base_url' || $key === 'endpoint_url')) {
                        unset($credentials[$key]);
                        continue;
                    }
                    if ($value === '' && in_array($key, ['client_id', 'username', 'store_id', 'recipient_city_id', 'recipient_zone_id', 'recipient_area_id', 'delivery_type', 'item_type'], true) && ! isset($credentials[$key])) {
                        // keep default for select-like ids when blank and not previously saved
                        if (isset($field['default'])) {
                            $credentials[$key] = (string) $field['default'];
                        }
                        continue;
                    }
                    if ($value === '') {
                        unset($credentials[$key]);
                    } else {
                        $credentials[$key] = $value;
                    }
                }
            }
            // keep the select defaults when the browser posted an empty value
            foreach ($driver->fields() as $field) {
                if (($field['type'] ?? '') === 'select' && empty($credentials[$field['key']]) && isset($field['default'])) {
                    $credentials[$field['key']] = (string) $field['default'];
                }
            }
            $courier->credentials = $credentials;
        }

        $courier->fill([
            'name' => $data['name'],
            'description' => $data['description'] ?? $courier->description,
            'note' => $data['note'] ?? $courier->note,
            'sort_order' => $data['sort_order'] ?? $courier->sort_order,
        ]);

        if ($driver) {
            $courier->mode = $data['mode'] ?? $courier->mode;
        }
        if ($request->has('is_active')) {
            $courier->is_active = $request->boolean('is_active');
        }
        $courier->save();

        ActivityLog::log('courier.updated', auth('admin')->id(), [
            'courier_id' => $courier->id,
            'code' => $courier->code,
            'mode' => $courier->mode,
            'is_active' => $courier->is_active,
            'credentials_changed' => $driver ? true : false,
        ], $request->ip());

        return redirect()->route('admin.couriers.edit', $courier)
            ->with('success', $courier->name.' saved.'.($driver ? ' Use “Test connection” below to confirm the API credentials work.' : ''));
    }

    public function toggle(Courier $courier): RedirectResponse
    {
        if (! $courier->is_active && $courier->isApi()) {
            $missing = $this->missingRequired($courier);
            if ($missing !== null) {
                return back()->with('error', 'Save the API credentials for '.$courier->name.' before activating it — still missing: '.$missing.'.');
            }
        }

        $courier->update(['is_active' => ! $courier->is_active]);

        ActivityLog::log('courier.toggled', auth('admin')->id(), [
            'courier_id' => $courier->id,
            'is_active' => (bool) $courier->is_active,
        ], request()->ip());

        return back()->with('success', $courier->name.' is now '.($courier->is_active ? 'active — it can be used for booking.' : 'inactive — hidden from the booking form.'));
    }

    public function test(Courier $courier, CourierService $service): RedirectResponse
    {
        $result = $service->test($courier);

        ActivityLog::log('courier.tested', auth('admin')->id(), [
            'courier_id' => $courier->id,
            'ok' => $result['ok'],
        ], request()->ip());

        return back()->with($result['ok'] ? 'success' : 'error', $courier->name.' connection test: '.$result['message']);
    }

    /** Booking defaults: auto status sync + sender (pickup) details used on courier parcels. */
    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'courier_auto_status' => ['nullable', 'in:0,1'],
            'courier_sender_name' => ['nullable', 'string', 'max:100'],
            'courier_sender_phone' => ['nullable', 'string', 'max:30'],
            'courier_sender_address' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::set('courier_auto_status', $request->input('courier_auto_status', '0') === '1' ? '1' : '0');
        Setting::set('courier_sender_name', trim((string) ($data['courier_sender_name'] ?? '')));
        Setting::set('courier_sender_phone', trim((string) ($data['courier_sender_phone'] ?? '')));
        Setting::set('courier_sender_address', trim((string) ($data['courier_sender_address'] ?? '')));

        ActivityLog::log('courier.settings.updated', auth('admin')->id(), [
            'auto_status' => Setting::get('courier_auto_status'),
        ], $request->ip());

        return back()->with('success', 'Courier booking defaults saved.');
    }

    /** Essential credentials still missing for an API courier (null when it is ready to activate). */
    private function missingRequired(Courier $courier): ?string
    {
        $required = match ($courier->driver) {
            'pathao' => ['client_id' => 'Client ID', 'client_secret' => 'Client secret', 'username' => 'Merchant email', 'password' => 'Merchant password', 'store_id' => 'Pickup store ID'],
            'steadfast' => ['api_key' => 'Api-Key', 'secret_key' => 'Secret-Key'],
            'redx' => ['access_token' => 'Access token', 'pickup_store_id' => 'Pickup store ID', 'delivery_area_id' => 'Delivery area ID'],
            default => [],
        };

        $missing = [];
        foreach ($required as $key => $label) {
            if (! $courier->hasCredential($key)) {
                $missing[] = $label;
            }
        }

        return $missing === [] ? null : implode(', ', $missing);
    }
}
