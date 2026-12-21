<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Editable settings. Each entry: key, label, type (text|number|bool|select|timezone), group, hint,
     * plus optional options[] (select), min/max/step (number).
     */
    private const SETTINGS = [
        ['key' => 'site_name', 'label' => 'Site Name', 'type' => 'text', 'group' => 'general', 'hint' => 'Shown in the header, footer and page titles.'],
        ['key' => 'site_tagline', 'label' => 'Tagline', 'type' => 'text', 'group' => 'general', 'hint' => null],
        ['key' => 'hotline', 'label' => 'Hotline Number', 'type' => 'text', 'group' => 'general', 'hint' => 'Displayed across the storefront.'],
        ['key' => 'support_email', 'label' => 'Support Email', 'type' => 'text', 'group' => 'general', 'hint' => null],
        ['key' => 'app_timezone', 'label' => 'Timezone', 'type' => 'timezone', 'group' => 'general', 'hint' => 'All dates and times in the admin, vendor portal and storefront are shown in this timezone. Timestamps stay stored in UTC.'],

        ['key' => 'currency_code', 'label' => 'Currency Code', 'type' => 'text', 'group' => 'currency', 'hint' => 'ISO 4217 code, e.g. BDT, USD, INR.'],
        ['key' => 'currency_symbol', 'label' => 'Currency Symbol', 'type' => 'text', 'group' => 'currency', 'hint' => 'Shown before or after every amount, e.g. ৳, $, €, Rs.'],
        ['key' => 'currency_position', 'label' => 'Symbol Position', 'type' => 'select', 'group' => 'currency', 'hint' => null, 'options' => ['before' => 'Before the amount — ৳1,21,000', 'after' => 'After the amount — 1,21,000 ৳']],
        ['key' => 'currency_decimals', 'label' => 'Decimal Places', 'type' => 'number', 'group' => 'currency', 'hint' => '0 for whole-taka amounts, 2 for prices with paisa/cents.', 'min' => 0, 'max' => 4, 'step' => 1],
        ['key' => 'currency_thousand_sep', 'label' => 'Thousands Separator', 'type' => 'text', 'group' => 'currency', 'hint' => 'Usually a comma ( , ). Leave blank for no grouping.'],
        ['key' => 'currency_grouping', 'label' => 'Digit Grouping', 'type' => 'select', 'group' => 'currency', 'hint' => null, 'options' => ['south_asian' => 'South Asian — lakh / crore (1,21,000)', 'international' => 'International — thousands (121,000)']],

        ['key' => 'vendor_commission_percent', 'label' => 'Platform Commission (%)', 'type' => 'number', 'group' => 'finance', 'hint' => 'Applied to every new order item. Default 7.5.', 'min' => 0, 'max' => 50, 'step' => 0.1],
        ['key' => 'delivery_charge_inside_dhaka', 'label' => 'Delivery Charge — Inside Dhaka', 'type' => 'number', 'group' => 'finance', 'hint' => 'In the store currency.', 'min' => 0, 'step' => 1],
        ['key' => 'delivery_charge_outside_dhaka', 'label' => 'Delivery Charge — Outside Dhaka', 'type' => 'number', 'group' => 'finance', 'hint' => 'In the store currency.', 'min' => 0, 'step' => 1],
        ['key' => 'free_delivery_min_order', 'label' => 'Free Delivery Min Order', 'type' => 'number', 'group' => 'finance', 'hint' => '0 disables free delivery.', 'min' => 0, 'step' => 1],

        ['key' => 'cod_enabled', 'label' => 'Cash on Delivery', 'type' => 'bool', 'group' => 'payments', 'hint' => null],
        ['key' => 'bkash_enabled', 'label' => 'bKash', 'type' => 'bool', 'group' => 'payments', 'hint' => 'Gateway wiring lands in a later phase.'],
        ['key' => 'nagad_enabled', 'label' => 'Nagad', 'type' => 'bool', 'group' => 'payments', 'hint' => null],
    ];

    public function index(): View
    {
        $items = collect(self::SETTINGS)->map(fn ($s) => $s + ['value' => Setting::get($s['key'])]);

        return view('admin.settings', [
            'groups' => $items->groupBy('group'),
            'timezones' => timezone_identifiers_list(),
            'currencyPreview' => \App\Support\Money::format(121000),
            'clockPreview' => Clock::display(now(), 'd M Y, h:i A T'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $flat = collect(self::SETTINGS)->keyBy('key');

        $rules = [];
        foreach ($flat as $key => $meta) {
            if ($meta['type'] === 'select') {
                $rules[$key] = ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($meta['options']))];
            } elseif ($meta['type'] === 'timezone') {
                $rules[$key] = ['nullable', 'string', \Illuminate\Validation\Rule::in(timezone_identifiers_list())];
            } else {
                $rules[$key] = ['nullable'];
            }
        }

        $validated = $request->validate($rules, [
            'app_timezone.in' => 'Pick a valid timezone from the list.',
            'currency_position.in' => 'Symbol position must be before or after the amount.',
            'currency_grouping.in' => 'Digit grouping must be South Asian or International.',
        ]);

        foreach ($validated as $key => $value) {
            $meta = $flat[$key];

            $value = match ($meta['type']) {
                'bool' => $request->boolean($key) ? '1' : '0',
                'number' => (string) (float) $value,
                'select', 'timezone' => (string) $value,
                default => trim((string) $value),
            };

            if ($meta['type'] === 'timezone' && ! in_array($value, timezone_identifiers_list(), true)) {
                $value = Clock::DEFAULT_TZ;
            }
            if ($key === 'currency_decimals') {
                $value = (string) max(0, min(4, (int) $value));
            }

            Setting::set($key, $value === '' ? null : $value, $meta['group']);
        }

        // commission validation: keep inside sane bounds
        $commission = Setting::get('vendor_commission_percent');
        if ($commission !== null && ((float) $commission < 0 || (float) $commission > 50)) {
            Setting::set('vendor_commission_percent', '7.5', 'finance');
        }

        return back()->with('success', 'Settings saved — the storefront picks them up immediately.');
    }
}
