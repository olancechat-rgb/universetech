<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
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
        // Payment methods moved to the payment_gateways dictionary (Phase 11B) — Settings → Payment Gateways.

        ['key' => 'pos_receipt_header', 'label' => 'Receipt Header', 'type' => 'textarea', 'group' => 'pos', 'hint' => 'Shop name / address lines printed at the top of the 80mm POS receipt — one line each.'],
        ['key' => 'pos_receipt_footer', 'label' => 'Receipt Footer', 'type' => 'text', 'group' => 'pos', 'hint' => 'Small thank-you line at the bottom of the receipt.'],
        ['key' => 'pos_return_policy', 'label' => 'Return Policy Line', 'type' => 'text', 'group' => 'pos', 'hint' => 'Printed on the receipt below the totals.'],
        ['key' => 'pos_default_warehouse_id', 'label' => 'Default POS Warehouse', 'type' => 'select', 'group' => 'pos', 'hint' => 'Pre-selected warehouse when a cashier opens a shift (the terminal also remembers the last warehouse used).', 'options' => []],
        ['key' => 'pos_discount_max_percent', 'label' => 'Max Discount (%)', 'type' => 'number', 'group' => 'pos', 'hint' => 'Highest discount a cashier may give on a POS sale (fixed or %). 0 = no discount allowed.', 'min' => 0, 'max' => 100, 'step' => 0.1],
        ['key' => 'pos_auto_print', 'label' => 'Auto-print Receipt', 'type' => 'bool', 'group' => 'pos', 'hint' => 'Open the browser print dialog automatically after a sale completes.'],
        ['key' => 'pos_allow_negative_stock', 'label' => 'Allow Negative Stock on POS Sale', 'type' => 'bool', 'group' => 'pos', 'hint' => 'Off: a POS sale is blocked when the warehouse does not have enough stock.'],

        ['key' => 'accounts_auto_post', 'label' => 'Auto-post Vouchers', 'type' => 'bool', 'group' => 'accounts', 'hint' => 'On: POS sales, online orders, refunds, vendor payouts and purchase receipts post vouchers automatically.'],
        ['key' => 'accounts_cash', 'label' => 'Cash Account', 'type' => 'select', 'group' => 'accounts', 'hint' => 'POS cash sales, COD collections, cash expenses and POS refunds.', 'options' => []],
        ['key' => 'accounts_bank', 'label' => 'Bank Account', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Card / bKash / bank tenders, gateway payments and vendor payouts.', 'options' => []],
        ['key' => 'accounts_receivable', 'label' => 'Accounts Receivable', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Online order dues — debited when an order is delivered, credited when payment is received.', 'options' => []],
        ['key' => 'accounts_sales', 'label' => 'Sales Revenue', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Credited with goods sold (POS sales and delivered online orders).', 'options' => []],
        ['key' => 'accounts_sales_return', 'label' => 'Sales Return & Refunds', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Contra-income — debited for POS returns and online refunds.', 'options' => []],
        ['key' => 'accounts_delivery_income', 'label' => 'Delivery Income', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Credited with delivery charges on delivered online orders.', 'options' => []],
        ['key' => 'accounts_cogs', 'label' => 'Cost of Goods Sold', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Vendor share of delivered online orders.', 'options' => []],
        ['key' => 'accounts_vendor_payable', 'label' => 'Vendor Payable', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Vendor share awaiting payout — credited on delivery, debited when a payout is paid.', 'options' => []],
        ['key' => 'accounts_commission_income', 'label' => 'Vendor Commission Income', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Platform commission kept from vendor sales (available for manual vouchers).', 'options' => []],
        ['key' => 'accounts_inventory', 'label' => 'Inventory (Stock)', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Debited when purchase order goods are received.', 'options' => []],
        ['key' => 'accounts_payable', 'label' => 'Accounts Payable', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Supplier dues — credited when purchase goods are received on credit.', 'options' => []],
        ['key' => 'accounts_salary_expense', 'label' => 'Salary Expense', 'type' => 'select', 'group' => 'accounts', 'hint' => 'Payroll vouchers (HR → Payroll → Post voucher) debit this account.', 'options' => []],
    ];

    /** Editable settings with dynamic options (POS default warehouse list, accounts mapping codes). */
    private function settingsMeta(): array
    {
        $warehouses = \App\Models\Warehouse::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code']);
        $options = ['' => 'Use the default warehouse flag'];
        foreach ($warehouses as $w) {
            $options[(string) $w->id] = $w->name.' ('.$w->code.')';
        }

        $accountOptions = [];
        foreach (Account::query()->orderBy('code')->get() as $account) {
            $accountOptions[(string) $account->code] = $account->code.' — '.$account->name.($account->is_active ? '' : ' (inactive)');
        }
        $accountKeys = [];
        foreach ((array) config('accounts.roles') as $meta) {
            $accountKeys[] = (string) $meta[0];
        }

        return array_map(function (array $s) use ($options, $accountOptions, $accountKeys): array {
            if ($s['key'] === 'pos_default_warehouse_id') {
                $s['options'] = $options;
            }
            if (in_array($s['key'], $accountKeys, true)) {
                $s['options'] = $accountOptions;
            }

            return $s;
        }, self::SETTINGS);
    }

    public function index(): View
    {
        $items = collect($this->settingsMeta())->map(fn ($s) => $s + ['value' => Setting::get($s['key'])]);

        return view('admin.settings', [
            'groups' => $items->groupBy('group'),
            'timezones' => timezone_identifiers_list(),
            'currencyPreview' => \App\Support\Money::format(121000),
            'clockPreview' => Clock::display(now(), 'd M Y, h:i A T'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $flat = collect($this->settingsMeta())->keyBy('key');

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
            if ($key === 'pos_discount_max_percent') {
                $value = (string) max(0, min(100, (float) $value));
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
