<?php

namespace App\Services\Accounts;

use App\Models\Account;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\VendorPayout;
use App\Models\Voucher;
use App\Models\VoucherLine;
use App\Support\Clock;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * LedgerService (Phase 14) — the single door for double-entry bookkeeping.
 *
 *   post()          validate a balanced voucher (Σ debit == Σ credit) → voucher + lines; idempotent by reference_key
 *   auto()          build + post a voucher for a business event using Settings → Accounts mapping
 *   void()          void a posted voucher by posting its reversal (rows are never deleted)
 *   ledger()        account statement: opening, lines with running balance, totals, closing
 *   trialBalance()  every account's debit / credit totals as of a date (must balance)
 *   profitLoss()    income − expenses for a period
 *   balanceSheet()  assets vs liabilities + equity + current profit as of a date
 *   dayBook()       all vouchers of one date
 *
 * Signed conventions: debit = positive, credit = negative (openingSigned(), ledger running balance).
 * Automatic posting is skipped (null, logged) when accounts_auto_post is off or anything is misconfigured —
 * it must never break a sale.
 */
class LedgerService
{
    /* ================================================================== posting */

    /**
     * Post a balanced voucher.
     *
     * Each line: ['account_id' => int] or ['code' => '1000'], 'debit', 'credit',
     *            optional 'party_type', 'party_id', 'memo'.
     * When $referenceKey already exists the existing voucher is returned — nothing is written (idempotent).
     *
     * @param  array<int, array<string, mixed>>  $lines
     *
     * @throws AccountsException
     */
    public function post(
        array $lines,
        string $type,
        string $date,
        string $narration,
        ?string $reference = null,
        ?string $referenceKey = null,
        ?int $actorId = null,
        string $source = 'manual',
        ?int $branchId = null,
    ): Voucher {
        if (! array_key_exists($type, (array) config('accounts.types'))) {
            throw new AccountsException('Unknown voucher type "'.$type.'".');
        }

        try {
            $date = Carbon::parse($date)->toDateString();
        } catch (\Throwable) {
            throw new AccountsException('Enter a valid voucher date.');
        }

        $narration = trim($narration);
        if ($narration === '') {
            throw new AccountsException('Enter a narration for the voucher.');
        }
        $narration = Str::limit($narration, 295, '');

        $reference = $reference !== null ? Str::limit(trim($reference), 78, '') : null;
        if ($reference === '') {
            $reference = null;
        }
        $referenceKey = $referenceKey !== null ? trim($referenceKey) : null;
        if ($referenceKey === '') {
            $referenceKey = null;
        }

        $clean = [];
        foreach ($lines as $i => $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit < 0 || $credit < 0) {
                throw new AccountsException('Debit and credit amounts cannot be negative (line '.($i + 1).').');
            }
            if ($debit > 0 && $credit > 0) {
                throw new AccountsException('A line can carry a debit or a credit — not both (line '.($i + 1).').');
            }
            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }

            $account = null;
            if (! empty($line['account_id'])) {
                $account = Account::query()->find((int) $line['account_id']);
            } elseif (! empty($line['code'])) {
                $account = Account::query()->where('code', (string) $line['code'])->first();
            }
            if (! $account) {
                throw new AccountsException('Line '.($i + 1).': pick an account.');
            }
            if (! $account->is_active) {
                throw new AccountsException('Account '.$account->code.' — '.$account->name.' is inactive and cannot take new entries.');
            }

            $partyType = $line['party_type'] ?? null;
            if ($partyType !== null && $partyType !== '' && ! array_key_exists($partyType, VoucherLine::PARTY_TYPES)) {
                $partyType = null;
            }
            $memo = isset($line['memo']) ? trim((string) $line['memo']) : '';

            $clean[] = [
                'account_id' => $account->id,
                'debit' => $debit,
                'credit' => $credit,
                'party_type' => $partyType ?: null,
                'party_id' => $partyType && ! empty($line['party_id']) ? (int) $line['party_id'] : null,
                'memo' => $memo !== '' ? Str::limit($memo, 195, '') : null,
            ];
        }

        if (count($clean) < 2) {
            throw new AccountsException('A voucher needs at least two lines (one debit and one credit).');
        }

        $totalDebit = round(array_sum(array_column($clean, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($clean, 'credit')), 2);
        if ($totalDebit <= 0) {
            throw new AccountsException('Enter a debit and a credit amount greater than zero.');
        }
        if (abs($totalDebit - $totalCredit) >= 0.01) {
            throw new AccountsException(sprintf(
                'Voucher is not balanced — total debit %s vs total credit %s (difference %s).',
                Money::format($totalDebit), Money::format($totalCredit), Money::format(abs($totalDebit - $totalCredit))
            ));
        }

        return DB::transaction(function () use ($clean, $type, $date, $narration, $reference, $referenceKey, $actorId, $source, $totalDebit, $branchId): Voucher {
            if ($referenceKey !== null) {
                $existing = Voucher::query()->where('reference_key', $referenceKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $voucher = Voucher::query()->create([
                'voucher_no' => $this->nextNumber($type, $date),
                'type' => $type,
                'date' => $date,
                'reference' => $reference,
                'narration' => $narration,
                'total_amount' => $totalDebit,
                'status' => Voucher::STATUS_POSTED,
                'reference_key' => $referenceKey,
                'source' => $source,
                'branch_id' => $branchId !== null && $branchId > 0 ? $branchId : null,
                'created_by' => $actorId,
                'posted_at' => now(),
            ]);

            foreach ($clean as $line) {
                VoucherLine::query()->create($line + ['voucher_id' => $voucher->id]);
            }

            return $voucher->load('lines.account');
        });
    }

    /* ================================================================== automatic posting */

    /**
     * Post the automatic voucher for a business event (config/accounts.php roles + Settings → Accounts).
     * Silent no-op (null) when auto posting is off, the event does not apply, or the key already exists.
     */
    public function auto(string $event, array $payload): ?Voucher
    {
        try {
            $enabled = (string) Setting::get((string) config('accounts.auto_post_setting', 'accounts_auto_post'), '1');
            if ($enabled !== '1') {
                return null;
            }

            $built = $this->buildAuto($event, $payload);
            if ($built === null) {
                return null;
            }

            return $this->post(
                $built['lines'], $built['type'], $built['date'], $built['narration'],
                $built['reference'] ?? null, $built['key'] ?? null, null, 'auto',
                isset($built['branch']) ? (int) $built['branch'] : null
            );
        } catch (\Throwable $e) {
            Log::warning('Accounts auto-post failed ['.$event.']: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @return array{lines: array<int, array<string, mixed>>, type: string, date: string, narration: string, reference: ?string, key: ?string, branch?: ?int}|null
     */
    private function buildAuto(string $event, array $payload): ?array
    {
        $today = Clock::now()->format('Y-m-d');

        switch ($event) {
            /* ---------------------------------------------------------- POS counter sale: Dr Cash / Bank, Cr Sales */
            case 'pos_sale': {
                $order = $payload['order'] ?? null;
                if (! $order instanceof Order || $order->channel !== Order::CHANNEL_POS) {
                    return null;
                }
                $total = round((float) $order->total, 2);
                if ($total <= 0) {
                    return null;
                }

                $payments = Payment::query()->where('order_id', $order->id)->where('status', Payment::STATUS_PAID)->get();
                $other = round((float) $payments->filter(fn (Payment $p): bool => $p->method !== 'cash')->sum('amount'), 2);
                $cashNet = round($total - $other, 2); // cash tendered minus change given back

                $lines = [];
                if ($cashNet > 0) {
                    $lines[] = $this->ln($this->accountFor('cash'), $cashNet, 0, 'POS sale '.$order->order_no);
                }
                if ($other > 0) {
                    $lines[] = $this->ln($this->accountFor('bank'), $other, 0, 'POS tenders — bKash / card / bank');
                }
                $lines[] = $this->ln($this->accountFor('sales'), 0, $total, 'POS sale '.$order->order_no);

                return [
                    'lines' => $lines,
                    'type' => 'receipt',
                    'date' => Clock::display($order->placed_at ?? $order->created_at, 'Y-m-d') ?: $today,
                    'narration' => 'POS sale '.$order->order_no.' — '.$order->customer_name,
                    'reference' => $order->order_no,
                    'key' => 'pos_sale:'.$order->id,
                    'branch' => $order->warehouse_id ? (int) $order->warehouse_id : null,
                ];
            }

            /* ---------------------------------------------------------- POS return: Dr Sales Return, Cr Cash */
            case 'pos_return': {
                $return = $payload['return'] ?? null;
                $order = $payload['order'] ?? null;
                if (! $return instanceof \App\Models\PosReturn) {
                    return null;
                }
                $amount = round((float) $return->amount, 2);
                if ($amount <= 0) {
                    return null;
                }
                $order = $order instanceof Order ? $order : Order::query()->find($return->order_id);
                $ref = $return->return_no.($order ? ' · '.$order->order_no : '');

                return [
                    'lines' => [
                        $this->ln($this->accountFor('sales_return'), $amount, 0, 'Refund '.$ref),
                        $this->ln($this->accountFor('cash'), 0, $amount, 'POS refund '.$ref),
                    ],
                    'type' => 'payment',
                    'date' => Clock::display($return->returned_at ?? now(), 'Y-m-d') ?: $today,
                    'narration' => Str::limit('POS return '.$return->return_no.($order ? ' — '.$order->order_no : '').($return->reason ? ' — '.$return->reason : ''), 290, ''),
                    'reference' => $return->return_no,
                    'key' => 'pos_return:'.$return->id,
                    'branch' => $order && $order->warehouse_id ? (int) $order->warehouse_id : ($return->warehouse_id ? (int) $return->warehouse_id : null),
                ];
            }

            /* ---------------------------------------------------------- online payment received: Dr Cash (COD) / Bank, Cr AR */
            case 'order_paid': {
                $payment = $payload['payment'] ?? null;
                if (! $payment instanceof Payment) {
                    return null;
                }
                $order = $payload['order'] ?? null;
                $order = $order instanceof Order ? $order : Order::query()->find($payment->order_id);
                if (! $order || $order->channel === Order::CHANNEL_POS) {
                    return null;
                }
                $amount = round((float) $payment->amount, 2);
                if ($amount <= 0) {
                    return null;
                }
                $role = in_array($payment->method, ['cod', 'cash'], true) ? 'cash' : 'bank';

                $key = 'order_paid:'.$order->id;
                if (Voucher::query()->where('reference_key', $key)->exists()) {
                    // A second paid payment for the same order (e.g. an extra offline collection) gets its own key.
                    $key = $this->uniqueKey('order_paid:'.$order->id.':'.$payment->id);
                }

                return [
                    'lines' => [
                        $this->ln($this->accountFor($role), $amount, 0, 'Payment received — '.strtoupper((string) $payment->method)),
                        $this->ln($this->accountFor('receivable'), 0, $amount, 'Order '.$order->order_no),
                    ],
                    'type' => 'receipt',
                    'date' => Clock::display($payment->paid_at ?? now(), 'Y-m-d') ?: $today,
                    'narration' => 'Payment received — '.$order->order_no.' ('.PaymentGateway::label($payment->gateway_code ?: $payment->method).')',
                    'reference' => $order->order_no,
                    'key' => $key,
                    'branch' => $order->warehouse_id ? (int) $order->warehouse_id : null,
                ];
            }

            /* ---------------------------------------------------------- online sale delivered (gross + vendor share as COGS) */
            case 'order_sale': {
                $order = $payload['order'] ?? null;
                if (! $order instanceof Order || $order->channel === Order::CHANNEL_POS) {
                    return null;
                }
                $total = round((float) $order->total, 2);
                if ($total <= 0) {
                    return null;
                }
                $goodsNet = round((float) $order->subtotal - (float) $order->discount, 2);
                $delivery = round((float) $order->delivery_fee, 2);
                $vendorShare = $order->vendor_id ? round($total - (float) $order->commission_amount, 2) : 0.0;
                if ($vendorShare < 0) {
                    $vendorShare = 0.0;
                }

                $lines = [
                    $this->ln($this->accountFor('receivable'), $total, 0, 'Order '.$order->order_no, 'customer', $order->user_id),
                ];
                if ($goodsNet > 0) {
                    $lines[] = $this->ln($this->accountFor('sales'), 0, $goodsNet, 'Goods — '.$order->order_no);
                }
                if ($delivery > 0) {
                    $lines[] = $this->ln($this->accountFor('delivery_income'), 0, $delivery, 'Delivery — '.$order->order_no);
                }
                if ($vendorShare > 0) {
                    $lines[] = $this->ln($this->accountFor('cogs'), $vendorShare, 0, 'Vendor share — '.$order->order_no, 'vendor', $order->vendor_id);
                    $lines[] = $this->ln($this->accountFor('vendor_payable'), 0, $vendorShare, 'Vendor share awaiting payout — '.$order->order_no, 'vendor', $order->vendor_id);
                }

                return [
                    'lines' => $lines,
                    'type' => 'journal',
                    'date' => $today,
                    'narration' => 'Sale delivered — '.$order->order_no.' · '.$order->customer_name,
                    'reference' => $order->order_no,
                    'key' => 'order_sale:'.$order->id,
                    'branch' => $order->warehouse_id ? (int) $order->warehouse_id : null,
                ];
            }

            /* ---------------------------------------------------------- refund of a paid online order */
            case 'refund': {
                $payment = $payload['payment'] ?? null;
                if (! $payment instanceof Payment) {
                    return null;
                }
                $order = $payload['order'] ?? null;
                $order = $order instanceof Order ? $order : Order::query()->find($payment->order_id);
                if (! $order || $order->channel === Order::CHANNEL_POS) {
                    return null; // POS refunds post through pos_return
                }
                $amount = round((float) ($payload['amount'] ?? $payment->amount), 2);
                if ($amount <= 0) {
                    return null;
                }

                // Delivered → contra-income (Sales Return). Not delivered yet → the payment receipt is simply reversed.
                $delivered = Voucher::query()->where('reference_key', 'order_sale:'.$order->id)->exists();
                $role = in_array($payment->method, ['cod', 'cash'], true) ? 'cash' : 'bank';

                return [
                    'lines' => [
                        $this->ln($this->accountFor($delivered ? 'sales_return' : 'receivable'), $amount, 0, ($delivered ? 'Sales return — ' : 'Receipt reversed — ').$order->order_no),
                        $this->ln($this->accountFor($role), 0, $amount, 'Refund '.$order->order_no.' ('.strtoupper((string) $payment->method).')'),
                    ],
                    'type' => 'payment',
                    'date' => $today,
                    'narration' => 'Refund — '.$order->order_no.' ('.PaymentGateway::label($payment->gateway_code ?: $payment->method).')',
                    'reference' => $order->order_no,
                    'key' => 'refund:'.$payment->id,
                    'branch' => $order->warehouse_id ? (int) $order->warehouse_id : null,
                ];
            }

            /* ---------------------------------------------------------- vendor payout paid: Dr Vendor Payable, Cr Bank */
            case 'payout': {
                $payout = $payload['payout'] ?? null;
                if (! $payout instanceof VendorPayout) {
                    return null;
                }
                $amount = round((float) $payout->amount, 2);
                if ($amount <= 0) {
                    return null;
                }
                $payout->loadMissing('vendor');

                return [
                    'lines' => [
                        $this->ln($this->accountFor('vendor_payable'), $amount, 0, 'Payout — '.($payout->vendor->shop_name ?? 'vendor'), 'vendor', $payout->vendor_id),
                        $this->ln($this->accountFor('bank'), 0, $amount, 'Payout '.($payout->reference ?: '#'.$payout->id)),
                    ],
                    'type' => 'payment',
                    'date' => Clock::display($payout->processed_at ?? now(), 'Y-m-d') ?: $today,
                    'narration' => 'Vendor payout — '.($payout->vendor->shop_name ?? 'vendor').' ('.$payout->method.')',
                    'reference' => $payout->reference ?: 'PAYOUT-'.$payout->id,
                    'key' => 'payout:'.$payout->id,
                ];
            }

            /* ---------------------------------------------------------- purchase received: Dr Inventory, Cr AP (supplier) */
            case 'purchase': {
                $po = $payload['po'] ?? null;
                if (! $po instanceof PurchaseOrder) {
                    return null;
                }
                $value = round((float) ($payload['value'] ?? 0), 2);
                if ($value <= 0) {
                    return null;
                }
                $po->loadMissing('supplier');

                // Phase 18: goods received always credit Accounts Payable (supplier party).
                // Payments to the supplier are posted separately by Supply Chain (Dr AP / Cr Cash-Bank).
                return [
                    'lines' => [
                        $this->ln($this->accountFor('inventory'), $value, 0, 'Goods received — '.$po->po_no, 'supplier', $po->supplier_id),
                        $this->ln($this->accountFor('payable'), 0, $value, 'Payable — '.$po->po_no, 'supplier', $po->supplier_id),
                    ],
                    'type' => 'journal',
                    'date' => $today,
                    'narration' => 'Purchase received — '.$po->po_no.($po->supplier ? ' · '.$po->supplier->name : ''),
                    'reference' => $po->po_no,
                    'key' => $this->uniqueKey('purchase:'.$po->id),
                    'branch' => $po->warehouse_id ? (int) $po->warehouse_id : null,
                ];
            }

            /* ---------------------------------------------------------- payroll paid (HR, Phase 15): Dr Salary Expense, Cr Cash / Bank */
            case 'payroll': {
                $payroll = $payload['payroll'] ?? null;
                if (! $payroll instanceof Payroll) {
                    return null;
                }
                $items = PayrollItem::query()->where('payroll_id', $payroll->id)->whereNotNull('paid_at')->get();
                if ($items->isEmpty()) {
                    return null;
                }
                $cash = 0.0;
                $bank = 0.0;
                $commission = 0.0;
                foreach ($items as $item) {
                    $commission += (float) $item->commission; // Phase 21 — staff sales commission inside the payslip
                    $net = round((float) $item->net_pay, 2);
                    if ($net <= 0) {
                        continue;
                    }
                    if ($item->payment_method === 'cash') {
                        $cash += $net;
                    } else {
                        $bank += $net; // bank transfer + bKash go through the bank account
                    }
                }
                $cash = round($cash, 2);
                $bank = round($bank, 2);
                $commission = round($commission, 2);
                $total = round($cash + $bank, 2);
                if ($total <= 0) {
                    return null;
                }

                $salaryAccount = $this->accountFor('salary_expense');
                $monthLabel = Payroll::monthLabel((string) $payroll->month);
                if ($commission > 0 && $commission < $total) {
                    // Split the salary expense: salary (total − commission) + sales commission.
                    $lines = [
                        $this->ln($salaryAccount, round($total - $commission, 2), 0, 'Salary — '.$monthLabel),
                        $this->ln($salaryAccount, $commission, 0, 'Sales commission — '.$monthLabel),
                    ];
                } else {
                    $label = ($commission > 0 && $commission >= $total ? 'Sales commission — ' : 'Salary — ').$monthLabel;
                    $lines = [$this->ln($salaryAccount, $total, 0, $label)];
                }
                if ($cash > 0) {
                    $lines[] = $this->ln($this->accountFor('cash'), 0, $cash, 'Salary paid in cash');
                }
                if ($bank > 0) {
                    $lines[] = $this->ln($this->accountFor('bank'), 0, $bank, 'Salary paid by bank / bKash');
                }

                return [
                    'lines' => $lines,
                    'type' => 'payment',
                    'date' => $today,
                    'narration' => 'Salary payroll — '.$payroll->title.' ('.Payroll::monthLabel((string) $payroll->month).')',
                    'reference' => $payroll->month,
                    'key' => 'payroll:'.$payroll->id,
                ];
            }
        }

        return null;
    }

    /**
     * Resolve the account configured for a role (cash, bank, receivable, …) from Settings → Accounts,
     * falling back to the default code in config/accounts.php.
     */
    public function accountFor(string $role): Account
    {
        $meta = config('accounts.roles.'.$role);
        if (! is_array($meta)) {
            throw new AccountsException('Unknown account role "'.$role.'".');
        }
        [$settingKey, $defaultCode] = $meta;
        $code = trim((string) (Setting::get($settingKey) ?? ''));
        if ($code === '') {
            $code = (string) $defaultCode;
        }

        $account = Account::query()->where('code', $code)->first()
            ?? Account::query()->where('code', $defaultCode)->first();
        if (! $account) {
            throw new AccountsException('Account code '.$code.' ('.$role.') was not found in the chart of accounts.');
        }

        return $account;
    }

    /** Returns $base when no voucher uses it, else $base:2, $base:3 … */
    public function uniqueKey(string $base): string
    {
        if (! Voucher::query()->where('reference_key', $base)->exists()) {
            return $base;
        }
        for ($i = 2; $i < 500; $i++) {
            $candidate = $base.':'.$i;
            if (! Voucher::query()->where('reference_key', $candidate)->exists()) {
                return $candidate;
            }
        }

        return Str::limit($base, 70, '').':'.Str::lower(Str::random(6));
    }

    /** @return array<string, mixed> */
    private function ln(Account $account, float $debit, float $credit, ?string $memo = null, ?string $partyType = null, ?int $partyId = null): array
    {
        return [
            'account_id' => $account->id,
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'party_type' => $partyType && $partyId ? $partyType : null,
            'party_id' => $partyType && $partyId ? $partyId : null,
            'memo' => $memo,
        ];
    }

    /* ================================================================== void */

    /** Void a posted voucher by posting a reversal (debit ↔ credit). Voucher rows are never deleted. */
    public function void(Voucher $voucher, ?int $actorId = null, ?string $reason = null): Voucher
    {
        return DB::transaction(function () use ($voucher, $actorId, $reason): Voucher {
            $lock = Voucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($lock->status === Voucher::STATUS_VOID) {
                throw new AccountsException('Voucher '.$lock->voucher_no.' is already void.');
            }
            if ($lock->void_of_id) {
                throw new AccountsException('A reversal voucher cannot be voided — void the original voucher instead.');
            }

            $lock->load('lines');
            $lines = [];
            foreach ($lock->lines as $line) {
                $lines[] = [
                    'account_id' => $line->account_id,
                    'debit' => (float) $line->credit,
                    'credit' => (float) $line->debit,
                    'party_type' => $line->party_type,
                    'party_id' => $line->party_id,
                    'memo' => $line->memo,
                ];
            }

            $reason = $reason !== null ? trim($reason) : null;
            $reversal = $this->post(
                $lines,
                (string) $lock->type,
                Clock::now()->format('Y-m-d'),
                'Reversal of '.$lock->voucher_no.($reason ? ' — '.$reason : ''),
                $lock->voucher_no,
                'void:'.$lock->id,
                $actorId,
                'void',
                $lock->branch_id ? (int) $lock->branch_id : null
            );
            $reversal->forceFill(['void_of_id' => $lock->id])->save();

            $lock->forceFill(['status' => Voucher::STATUS_VOID, 'voided_at' => now()])->save();

            return $reversal->refresh()->load('lines.account');
        });
    }

    /* ================================================================== reports */

    /** Signed opening balance of an account as of just before $from (includes the account's opening balance). */
    public function openingBefore(Account $account, ?string $from = null): float
    {
        $signed = $account->openingSigned();
        if ($from === null) {
            return round($signed, 2);
        }

        $sum = DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->where('l.account_id', $account->id)
            ->where('v.date', '<', $from)
            ->selectRaw('COALESCE(SUM(l.debit), 0) - COALESCE(SUM(l.credit), 0) as net')
            ->value('net');

        return round($signed + (float) $sum, 2);
    }

    /**
     * Account statement between two dates.
     *
     * @return array{account: Account, from: string, to: string, opening: float, lines: array<int, array<string, mixed>>, debit: float, credit: float, closing: float}
     */
    public function ledger(Account $account, string $from, string $to): array
    {
        $opening = $this->openingBefore($account, $from);
        $running = $opening;
        $totalDr = 0.0;
        $totalCr = 0.0;

        $rows = VoucherLine::query()
            ->where('voucher_lines.account_id', $account->id)
            ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
            ->whereBetween('vouchers.date', [$from, $to])
            ->orderBy('vouchers.date')
            ->orderBy('vouchers.id')
            ->orderBy('voucher_lines.id')
            ->select('voucher_lines.*')
            ->with(['voucher:id,voucher_no,type,date,reference,narration,status,source,void_of_id', 'voucher.creator:id,name'])
            ->get();

        $lines = [];
        foreach ($rows as $row) {
            $debit = (float) $row->debit;
            $credit = (float) $row->credit;
            $running = round($running + $debit - $credit, 2);
            $totalDr += $debit;
            $totalCr += $credit;
            $lines[] = [
                'line' => $row,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $running,
            ];
        }

        return [
            'account' => $account,
            'from' => $from,
            'to' => $to,
            'opening' => $opening,
            'lines' => $lines,
            'debit' => round($totalDr, 2),
            'credit' => round($totalCr, 2),
            'closing' => $running,
        ];
    }

    /** Signed balance of every account (opening + all posted lines): [account_id => float]. */
    public function balancesByAccount(): array
    {
        $sums = DB::table('voucher_lines')
            ->selectRaw('account_id, COALESCE(SUM(debit), 0) as d, COALESCE(SUM(credit), 0) as c')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $out = [];
        foreach (Account::query()->get() as $account) {
            $row = $sums[$account->id] ?? null;
            $out[$account->id] = round($account->openingSigned() + (float) ($row->d ?? 0) - (float) ($row->c ?? 0), 2);
        }

        return $out;
    }

    /**
     * Trial balance as of a date (inclusive). Opening balances count as of the books' start.
     *
     * @return array{as_of: string, rows: array<int, array<string, mixed>>, debit: float, credit: float, balanced: bool}
     */
    public function trialBalance(?string $asOf = null): array
    {
        $asOf = $asOf ?: Clock::now()->format('Y-m-d');

        $sums = DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->where('v.date', '<=', $asOf)
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
            ->groupBy('l.account_id')
            ->get()
            ->keyBy('account_id');

        $rows = [];
        $totalDr = 0.0;
        $totalCr = 0.0;

        foreach (Account::query()->orderBy('code')->get() as $account) {
            $row = $sums[$account->id] ?? null;
            $opening = (float) $account->opening_balance;
            $openDr = $account->opening_type === 'credit' ? 0.0 : $opening;
            $openCr = $account->opening_type === 'credit' ? $opening : 0.0;

            $debit = round($openDr + (float) ($row->d ?? 0), 2);
            $credit = round($openCr + (float) ($row->c ?? 0), 2);
            if (abs($debit) < 0.005 && abs($credit) < 0.005) {
                continue;
            }

            $rows[] = ['account' => $account, 'debit' => $debit, 'credit' => $credit, 'net' => round($debit - $credit, 2)];
            $totalDr += $debit;
            $totalCr += $credit;
        }

        $totalDr = round($totalDr, 2);
        $totalCr = round($totalCr, 2);

        return [
            'as_of' => $asOf,
            'rows' => $rows,
            'debit' => $totalDr,
            'credit' => $totalCr,
            'balanced' => abs($totalDr - $totalCr) < 0.01,
        ];
    }

    /**
     * Profit & Loss for a period: income (credit − debit) minus expenses (debit − credit).
     *
     * @return array{from: string, to: string, income: array<int, array<string, mixed>>, expense: array<int, array<string, mixed>>, total_income: float, total_expense: float, net_profit: float}
     */
    public function profitLoss(string $from, string $to): array
    {
        $sums = DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->whereBetween('v.date', [$from, $to])
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
            ->groupBy('l.account_id')
            ->get()
            ->keyBy('account_id');

        $income = [];
        $expense = [];
        $totalIncome = 0.0;
        $totalExpense = 0.0;

        foreach (Account::query()->whereIn('type', [Account::TYPE_INCOME, Account::TYPE_EXPENSE])->orderBy('code')->get() as $account) {
            $row = $sums[$account->id] ?? null;
            $debit = (float) ($row->d ?? 0);
            $credit = (float) ($row->c ?? 0);

            if ($account->type === Account::TYPE_INCOME) {
                $amount = round($credit - $debit, 2);
                if (abs($amount) < 0.005) {
                    continue;
                }
                $income[] = ['account' => $account, 'amount' => $amount];
                $totalIncome += $amount;
            } else {
                $amount = round($debit - $credit, 2);
                if (abs($amount) < 0.005) {
                    continue;
                }
                $expense[] = ['account' => $account, 'amount' => $amount];
                $totalExpense += $amount;
            }
        }

        $totalIncome = round($totalIncome, 2);
        $totalExpense = round($totalExpense, 2);

        return [
            'from' => $from,
            'to' => $to,
            'income' => $income,
            'expense' => $expense,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'net_profit' => round($totalIncome - $totalExpense, 2),
        ];
    }

    /**
     * Balance sheet as of a date. Profit of the whole period (all income − all expenses ≤ asOf) is added
     * to equity as "Current Period Profit".
     *
     * @return array{as_of: string, asset: array<int, array<string, mixed>>, liability: array<int, array<string, mixed>>, equity: array<int, array<string, mixed>>, profit: float, total_asset: float, total_liability: float, total_equity: float, total_liability_equity: float, balanced: bool}
     */
    public function balanceSheet(?string $asOf = null): array
    {
        $asOf = $asOf ?: Clock::now()->format('Y-m-d');

        $sums = DB::table('voucher_lines as l')
            ->join('vouchers as v', 'v.id', '=', 'l.voucher_id')
            ->where('v.date', '<=', $asOf)
            ->selectRaw('l.account_id, COALESCE(SUM(l.debit), 0) as d, COALESCE(SUM(l.credit), 0) as c')
            ->groupBy('l.account_id')
            ->get()
            ->keyBy('account_id');

        $asset = [];
        $liability = [];
        $equity = [];
        $profit = 0.0;
        $totalAsset = 0.0;
        $totalLiability = 0.0;
        $totalEquity = 0.0;

        foreach (Account::query()->orderBy('code')->get() as $account) {
            $row = $sums[$account->id] ?? null;
            $net = round($account->openingSigned() + (float) ($row->d ?? 0) - (float) ($row->c ?? 0), 2);

            switch ($account->type) {
                case Account::TYPE_ASSET:
                    if (abs($net) < 0.005) {
                        break;
                    }
                    $asset[] = ['account' => $account, 'amount' => $net];
                    $totalAsset += $net;
                    break;
                case Account::TYPE_LIABILITY:
                    $amount = round(-$net, 2);
                    if (abs($amount) < 0.005) {
                        break;
                    }
                    $liability[] = ['account' => $account, 'amount' => $amount];
                    $totalLiability += $amount;
                    break;
                case Account::TYPE_EQUITY:
                    $amount = round(-$net, 2);
                    if (abs($amount) < 0.005) {
                        break;
                    }
                    $equity[] = ['account' => $account, 'amount' => $amount];
                    $totalEquity += $amount;
                    break;
                case Account::TYPE_INCOME:
                    $profit += -$net;
                    break;
                case Account::TYPE_EXPENSE:
                    $profit += -$net;
                    break;
            }
        }

        $totalAsset = round($totalAsset, 2);
        $totalLiability = round($totalLiability, 2);
        $totalEquity = round($totalEquity, 2);
        $profit = round($profit, 2);
        $totalLiabilityEquity = round($totalLiability + $totalEquity + $profit, 2);

        return [
            'as_of' => $asOf,
            'asset' => $asset,
            'liability' => $liability,
            'equity' => $equity,
            'profit' => $profit,
            'total_asset' => $totalAsset,
            'total_liability' => $totalLiability,
            'total_equity' => $totalEquity,
            'total_liability_equity' => $totalLiabilityEquity,
            'balanced' => abs($totalAsset - $totalLiabilityEquity) < 0.01,
        ];
    }

    /** All vouchers of one date with their lines. */
    public function dayBook(string $date): Collection
    {
        return Voucher::query()
            ->with(['lines.account', 'creator:id,name'])
            ->whereDate('date', $date)
            ->orderBy('id')
            ->get();
    }

    /* ================================================================== numbering */

    /** Voucher number: {PREFIX}-{YEAR}-{00001} — e.g. JV-2026-00001, PV-2026-00001. */
    private function nextNumber(string $type, string $date): string
    {
        $prefix = (string) (Voucher::typeMeta($type)['prefix'] ?? 'JV');
        $year = Carbon::parse($date)->format('Y');
        $base = $prefix.'-'.$year.'-';
        $last = Voucher::query()->where('voucher_no', 'like', $base.'%')->orderByDesc('voucher_no')->value('voucher_no');
        $seq = $last ? ((int) substr((string) $last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
