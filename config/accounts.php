<?php

/**
 * Phase 14 — Accounts Department configuration.
 *
 * The chart of accounts lives in the `accounts` table (seeded by the phase 14 migration).
 * Automatic vouchers read which account code to use from Settings → Accounts Mapping
 * (settings keys live in the `accounts` group: accounts_cash, accounts_bank, …).
 * NOTE: settings keys never contain dots — Setting::get() resolves dotted keys with data_get.
 */
return [

    // Master switch (Settings → Accounts). "0" turns every automatic voucher off.
    'auto_post_setting' => 'accounts_auto_post',

    // role => [setting key, default account code, label shown in Settings → Accounts]
    'roles' => [
        'cash' => ['accounts_cash', '1000', 'Cash in Hand'],
        'bank' => ['accounts_bank', '1010', 'Bank'],
        'receivable' => ['accounts_receivable', '1100', 'Accounts Receivable'],
        'inventory' => ['accounts_inventory', '1200', 'Inventory (Stock)'],
        'payable' => ['accounts_payable', '2000', 'Accounts Payable'],
        'vendor_payable' => ['accounts_vendor_payable', '2100', 'Vendor Payable'],
        'sales' => ['accounts_sales', '4000', 'Sales Revenue'],
        'sales_return' => ['accounts_sales_return', '4010', 'Sales Return & Refunds'],
        'delivery_income' => ['accounts_delivery_income', '4100', 'Delivery Income'],
        'commission_income' => ['accounts_commission_income', '4200', 'Vendor Commission Income'],
        'cogs' => ['accounts_cogs', '5000', 'Cost of Goods Sold'],
        'salary_expense' => ['accounts_salary_expense', '6010', 'Salary Expense'],
    ],

    // voucher type => [label, voucher_no prefix, pill class]
    'types' => [
        'journal' => ['label' => 'Journal Voucher', 'short' => 'Journal', 'prefix' => 'JV', 'class' => 'info'],
        'payment' => ['label' => 'Payment Voucher', 'short' => 'Payment', 'prefix' => 'PV', 'class' => 'danger'],
        'receipt' => ['label' => 'Receipt Voucher', 'short' => 'Receipt', 'prefix' => 'RV', 'class' => 'success'],
        'contra' => ['label' => 'Contra Voucher', 'short' => 'Contra', 'prefix' => 'CV', 'class' => 'pending'],
    ],

    // account (ledger) types in display order
    'account_types' => [
        'asset' => ['label' => 'Assets', 'single' => 'Asset', 'class' => 'info'],
        'liability' => ['label' => 'Liabilities', 'single' => 'Liability', 'class' => 'pending'],
        'equity' => ['label' => 'Equity', 'single' => 'Equity', 'class' => 'pending'],
        'income' => ['label' => 'Income', 'single' => 'Income', 'class' => 'success'],
        'expense' => ['label' => 'Expenses', 'single' => 'Expense', 'class' => 'danger'],
    ],

    // automatic posting events (labels used in docs / voucher source badges)
    'events' => [
        'pos_sale' => 'POS counter sale — Dr Cash / Bank, Cr Sales Revenue',
        'pos_return' => 'POS return / refund — Dr Sales Return, Cr Cash',
        'order_paid' => 'Online order payment received — Dr Cash (COD) / Bank, Cr Accounts Receivable',
        'order_sale' => 'Online order delivered — Dr Accounts Receivable, Cr Sales Revenue + Delivery Income; Dr COGS, Cr Vendor Payable (vendor share)',
        'refund' => 'Refund of a paid online order — Dr Sales Return (or AR if not yet delivered), Cr Cash / Bank',
        'payout' => 'Vendor payout paid — Dr Vendor Payable, Cr Bank',
        'purchase' => 'Purchase order goods received — Dr Inventory, Cr Accounts Payable (supplier)',
        'supplier_bill' => 'Direct supplier bill (no purchase order) — Dr Inventory, Cr Accounts Payable (supplier)',
        'supplier_payment' => 'Supplier payment — Dr Accounts Payable (supplier), Cr Cash / Bank (Phase 18)',
        'payroll' => 'Payroll paid — Dr Salary Expense, Cr Cash / Bank (Phase 15)',
    ],
];
