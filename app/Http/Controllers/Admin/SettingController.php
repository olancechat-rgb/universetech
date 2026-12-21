<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /** Editable settings: [key, label, type, group, hint] */
    private const SETTINGS = [
        ['site_name', 'Site Name', 'text', 'general', 'Shown in the header, footer and page titles.'],
        ['site_tagline', 'Tagline', 'text', 'general', null],
        ['hotline', 'Hotline Number', 'text', 'general', 'Displayed across the storefront.'],
        ['support_email', 'Support Email', 'text', 'general', null],
        ['vendor_commission_percent', 'Platform Commission (%)', 'number', 'finance', 'Applied to every new order item. Default 7.5.'],
        ['delivery_charge_inside_dhaka', 'Delivery — Inside Dhaka (৳)', 'number', 'finance', null],
        ['delivery_charge_outside_dhaka', 'Delivery — Outside Dhaka (৳)', 'number', 'finance', null],
        ['free_delivery_min_order', 'Free Delivery Min Order (৳)', 'number', 'finance', '0 disables free delivery.'],
        ['cod_enabled', 'Cash on Delivery', 'bool', 'payments', null],
        ['bkash_enabled', 'bKash', 'bool', 'payments', 'Gateway wiring lands in a later phase.'],
        ['nagad_enabled', 'Nagad', 'bool', 'payments', null],
    ];

    public function index(): View
    {
        return view('admin.settings', [
            'groups' => collect(self::SETTINGS)
                ->map(fn ($s) => $s + ['value' => Setting::get($s[0])])
                ->groupBy('3'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $flat = collect(self::SETTINGS)->keyBy('0');

        $validated = $request->validate(
            collect($flat)->mapWithKeys(fn ($s) => [$s[0] => ['nullable']])->all(),
        );

        foreach ($validated as $key => $value) {
            if (! $flat->has($key)) {
                continue;
            }
            $meta = $flat[$key];
            $value = match ($meta[2]) {
                'bool' => $request->boolean($key) ? '1' : '0',
                'number' => (string) (float) $value,
                default => trim((string) $value),
            };
            Setting::set($key, $value === '' ? null : $value, $meta[3]);
        }

        // commission validation: keep inside sane bounds
        $commission = Setting::get('vendor_commission_percent');
        if ($commission !== null && ((float) $commission < 0 || (float) $commission > 50)) {
            Setting::set('vendor_commission_percent', '7.5', 'finance');
        }

        return back()->with('success', 'Settings saved — the storefront picks them up immediately.');
    }
}
