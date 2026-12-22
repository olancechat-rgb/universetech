<?php

namespace App\Services\SupplyChain;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierPayment;
use App\Models\Voucher;
use App\Services\Accounts\AccountsException;
use App\Services\Accounts\LedgerService;
use App\Support\Clock;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SupplierLedgerService (Phase 18) — the single door for everything a company owes its suppliers.
 *
 *   Ledger (derived, never stored):   opening balance + bills − (non-voided) payments = balance due
 *   Ageing:                            every open bill (netted oldest-first against advances) in due-date buckets
 *   createBill()   PO-linked bill = bills goods already received (receipt voucher already posted Dr Inventory / Cr AP);
 *                  direct bill (no PO) posts its own voucher Dr Inventory / Cr Accounts Payable (supplier).
 *   recordPayment() payment against a bill or an advance → voucher Dr Accounts Payable (supplier) / Cr Cash or Bank.
 *   voidPayment()   reverses the voucher, keeps the row, recalculates bill + purchase-order paid amounts.
 *   deleteBill()    only when no payment rows exist; a direct bill's voucher is voided first.
 *
 * Money owed = positive balance. A negative balance is an advance we have with the supplier.
 */
class SupplierLedgerService
{
    public function __construct(private readonly LedgerService $ledger)
    {
    }

    /* ================================================================== totals & ageing */

    public function summary(Supplier $supplier): array
    {
        return $this->summariesFor(collect([$supplier]))[(int) $supplier->id];
    }

    /**
     * Totals + ageing for a set of suppliers in a handful of queries.
     *
     * @param  Collection<int, Supplier>  $suppliers  rows need id + opening_balance
     * @return array<int, array{opening: float, billed: float, paid: float, balance: float, overdue: float, advance: float,
     *                          bills: int, open_bills: int, last_payment_date: ?string, next_due_date: ?string,
     *                          ageing: array{current: float, d1_30: float, d31_60: float, d61_90: float, d90_plus: float}}>
     */
    public function summariesFor(Collection $suppliers): array
    {
        $ids = $suppliers->pluck('id')->map(fn ($id): int => (int) $id)->all();
        if ($ids === []) {
            return [];
        }

        $billRows = SupplierBill::query()
            ->whereIn('supplier_id', $ids)
            ->get(['id', 'supplier_id', 'amount', 'paid_amount', 'due_date', 'status']);

        $payRows = SupplierPayment::query()
            ->whereIn('supplier_id', $ids)
            ->whereNull('voided_at')
            ->get(['id', 'supplier_id', 'supplier_bill_id', 'amount', 'date']);

        $billsBy = $billRows->groupBy('supplier_id');
        $paysBy = $payRows->groupBy('supplier_id');

        $out = [];
        foreach ($suppliers as $supplier) {
            $bills = $billsBy->get($supplier->id, collect());
            $pays = $paysBy->get($supplier->id, collect());

            $opening = round((float) $supplier->opening_balance, 2);
            $billed = round((float) $bills->sum('amount'), 2);
            $paid = round((float) $pays->sum('amount'), 2);
            $age = $this->ageingFrom($opening, $bills, $pays);

            $lastPay = $pays->max(fn (SupplierPayment $p): string => $p->date?->toDateString() ?? '');

            $out[(int) $supplier->id] = [
                'opening' => $opening,
                'billed' => $billed,
                'paid' => $paid,
                'balance' => round($opening + $billed - $paid, 2),
                'overdue' => $age['overdue'],
                'advance' => $age['advance'],
                'bills' => $bills->count(),
                'open_bills' => $bills->whereIn('status', [SupplierBill::STATUS_UNPAID, SupplierBill::STATUS_PARTIAL])->count(),
                'last_payment_date' => $lastPay !== '' ? $lastPay : null,
                'next_due_date' => $age['next_due_date']?->format('Y-m-d'),
                'ageing' => $age['buckets'],
            ];
        }

        return $out;
    }

    /**
     * Ageing of what we owe as of today. Unallocated payments (advances) and a negative opening balance
     * are netted against the oldest dues first; the supplier opening balance itself counts as an old (90+) due.
     *
     * @param  Collection<int, SupplierBill>  $bills
     * @param  Collection<int, SupplierPayment>  $pays
     * @return array{buckets: array{current: float, d1_30: float, d31_60: float, d61_90: float, d90_plus: float},
     *               advance: float, overdue: float, next_due_date: ?Carbon}
     */
    private function ageingFrom(float $opening, Collection $bills, Collection $pays, ?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Clock::today())->copy()->startOfDay();

        $unallocated = round((float) $pays->whereNull('supplier_bill_id')->sum('amount'), 2);
        if ($opening < 0) {
            $unallocated = round($unallocated - $opening, 2);
            $opening = 0.0;
        }

        // Items still owed: the opening balance (no due date → oldest) + every bill's remaining.
        $items = [];
        if ($opening > 0.004) {
            $items[] = ['due' => null, 'remaining' => round($opening, 2)];
        }
        foreach ($bills as $bill) {
            $remaining = round((float) $bill->amount - (float) $bill->paid_amount, 2);
            if ($remaining > 0.004) {
                $items[] = ['due' => $bill->due_date?->copy()->startOfDay(), 'remaining' => $remaining];
            }
        }
        // Oldest first: no due date (opening / bill without due date) first, then earliest due date.
        usort($items, function (array $a, array $b): int {
            if ($a['due'] === null || $b['due'] === null) {
                return $a['due'] === null ? ($b['due'] === null ? 0 : -1) : 1;
            }

            return $a['due']->timestamp <=> $b['due']->timestamp;
        });

        foreach ($items as &$item) {
            if ($unallocated <= 0.004) {
                break;
            }
            $use = min($unallocated, $item['remaining']);
            $item['remaining'] = round($item['remaining'] - $use, 2);
            $unallocated = round($unallocated - $use, 2);
        }
        unset($item);

        $buckets = ['current' => 0.0, 'd1_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd90_plus' => 0.0];
        $overdue = 0.0;
        $nextDue = null;

        foreach ($items as $item) {
            $remaining = $item['remaining'];
            if ($remaining <= 0.004) {
                continue;
            }
            if ($item['due'] === null) {
                $buckets['d90_plus'] += $remaining;
                $overdue += $remaining;
                continue;
            }
            if ($item['due']->greaterThanOrEqualTo($asOf)) {
                $buckets['current'] += $remaining;
                if ($nextDue === null || $item['due']->lt($nextDue)) {
                    $nextDue = $item['due']->copy();
                }
                continue;
            }
            $days = (int) $item['due']->diffInDays($asOf);
            if ($days <= 30) {
                $buckets['d1_30'] += $remaining;
            } elseif ($days <= 60) {
                $buckets['d31_60'] += $remaining;
            } elseif ($days <= 90) {
                $buckets['d61_90'] += $remaining;
            } else {
                $buckets['d90_plus'] += $remaining;
            }
            $overdue += $remaining;
        }

        foreach ($buckets as $key => $value) {
            $buckets[$key] = round($value, 2);
        }

        return [
            'buckets' => $buckets,
            'advance' => round(max(0.0, $unallocated), 2),
            'overdue' => round($overdue, 2),
            'next_due_date' => $nextDue,
        ];
    }

    /* ================================================================== running ledger */

    /**
     * Chronological statement: opening balance, bills (+), payments (−), running balance.
     * $from / $to restrict the displayed rows — the opening row carries everything before $from.
     *
     * @return array{opening: float, rows: array<int, array<string, mixed>>, closing: float,
     *               totals: array{bills: float, payments: float}}
     */
    public function ledger(Supplier $supplier, ?string $from = null, ?string $to = null): array
    {
        $supplier->loadMissing(['bills.purchaseOrder:id,po_no', 'payments' => fn ($q) => $q->with('bill:id,bill_no')->orderBy('date')->orderBy('id')]);

        $events = [];
        foreach ($supplier->bills as $bill) {
            $events[] = [
                'sort' => [$bill->bill_date?->format('Y-m-d') ?? '', 1, (int) $bill->id],
                'date' => $bill->bill_date?->format('Y-m-d'),
                'type' => 'bill',
                'title' => 'Bill '.$bill->bill_no.($bill->purchaseOrder ? ' · '.$bill->purchaseOrder->po_no : ' · direct bill'),
                'reference' => $bill->bill_no,
                'due_date' => $bill->due_date?->format('Y-m-d'),
                'bill' => round((float) $bill->amount, 2),
                'paid' => 0.0,
                'status_label' => $bill->statusLabel(),
                'status_class' => $bill->statusClass(),
            ];
        }
        foreach ($supplier->payments as $payment) {
            if ($payment->voided_at !== null) {
                continue;
            }
            $events[] = [
                'sort' => [$payment->date?->format('Y-m-d') ?? '', 2, (int) $payment->id],
                'date' => $payment->date?->format('Y-m-d'),
                'type' => 'payment',
                'title' => 'Payment '.$payment->payment_no.' · '.$payment->methodLabel().($payment->bill ? ' · '.$payment->bill->bill_no : ' · advance'),
                'reference' => $payment->reference ?: $payment->payment_no,
                'due_date' => null,
                'bill' => 0.0,
                'paid' => round((float) $payment->amount, 2),
                'status_label' => null,
                'status_class' => null,
            ];
        }
        usort($events, fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        $carry = round((float) $supplier->opening_balance, 2);
        $inRange = [];

        foreach ($events as $event) {
            $date = $event['date'] ?? '';
            if ($from !== null && $from !== '' && $date < $from) {
                $carry = round($carry + $event['bill'] - $event['paid'], 2);
                continue;
            }
            $inRange[] = $event;
        }

        $rows = [[
            'date' => null,
            'type' => 'opening',
            'title' => 'Opening balance',
            'reference' => null,
            'due_date' => null,
            'bill' => 0.0,
            'paid' => 0.0,
            'status_label' => null,
            'status_class' => null,
            'balance' => $carry,
        ]];
        $totals = ['bills' => 0.0, 'payments' => 0.0];

        foreach ($inRange as $event) {
            $date = $event['date'] ?? '';
            if ($to !== null && $to !== '' && $date > $to) {
                continue;
            }
            $carry = round($carry + $event['bill'] - $event['paid'], 2);
            $totals['bills'] = round($totals['bills'] + $event['bill'], 2);
            $totals['payments'] = round($totals['payments'] + $event['paid'], 2);
            unset($event['sort']);
            $rows[] = $event + ['balance' => $carry];
        }

        return [
            'opening' => (float) $rows[0]['balance'],
            'rows' => $rows,
            'closing' => $carry,
            'totals' => $totals,
        ];
    }

    /* ================================================================== purchase orders */

    /** Value of goods received against a PO: Σ quantity_received × unit_cost. */
    public function receivedValue(PurchaseOrder $po): float
    {
        $po->loadMissing('items');

        return round((float) $po->items->sum(fn ($item): float => (int) $item->quantity_received * (float) $item->unit_cost), 2);
    }

    /** Total already billed for a PO. */
    public function billedFor(PurchaseOrder $po): float
    {
        return round((float) SupplierBill::query()->where('purchase_order_id', $po->id)->sum('amount'), 2);
    }

    /* ================================================================== bills */

    /**
     * @param  array{supplier_id: int, purchase_order_id?: ?int, bill_no?: ?string, bill_date: string,
     *               due_date?: ?string, amount: float|string, note?: ?string}  $data
     */
    public function createBill(array $data, ?int $actorId = null): SupplierBill
    {
        return DB::transaction(function () use ($data, $actorId): SupplierBill {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail((int) $data['supplier_id']);
            $amount = round((float) $data['amount'], 2);
            $po = null;

            if (! empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::query()->whereKey((int) $data['purchase_order_id'])->lockForUpdate()->first();
                if (! $po) {
                    throw new SupplyChainException('The selected purchase order no longer exists.');
                }
                if ((int) $po->supplier_id !== (int) $supplier->id) {
                    throw new SupplyChainException('Purchase order '.$po->po_no.' belongs to a different supplier.');
                }
                if (in_array($po->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_CANCELLED], true)) {
                    throw new SupplyChainException('Only ordered or received purchase orders can be billed — '.$po->po_no.' is '.$po->statusLabel().'.');
                }
                $unbilled = round($this->receivedValue($po) - $this->billedFor($po), 2);
                if ($unbilled <= 0.004) {
                    throw new SupplyChainException('Everything received against '.$po->po_no.' is already billed.');
                }
                if ($amount > $unbilled + 0.004) {
                    throw new SupplyChainException('Bill amount cannot exceed the unbilled received value of '.Money::format($unbilled).' for '.$po->po_no.'.');
                }
            }

            if ($amount <= 0) {
                throw new SupplyChainException('Enter a bill amount greater than zero.');
            }

            $billDate = Carbon::parse($data['bill_date'])->toDateString();
            $dueDate = ! empty($data['due_date'])
                ? Carbon::parse($data['due_date'])->toDateString()
                : Carbon::parse($billDate)->addDays(max(0, (int) $supplier->payment_terms_days))->toDateString();
            if ($dueDate < $billDate) {
                throw new SupplyChainException('The due date cannot be earlier than the bill date.');
            }

            $billNo = trim((string) ($data['bill_no'] ?? ''));
            if ($billNo === '') {
                $billNo = $this->nextNumber('SB', SupplierBill::class, 'bill_no');
            }
            if (SupplierBill::query()->where('supplier_id', $supplier->id)->where('bill_no', $billNo)->exists()) {
                throw new SupplyChainException('Bill number "'.$billNo.'" already exists for '.$supplier->name.'.');
            }

            $bill = SupplierBill::query()->create([
                'bill_no' => $billNo,
                'supplier_id' => $supplier->id,
                'purchase_order_id' => $po?->id,
                'bill_date' => $billDate,
                'due_date' => $dueDate,
                'amount' => $amount,
                'paid_amount' => 0,
                'status' => SupplierBill::STATUS_UNPAID,
                'note' => ($data['note'] ?? null) ?: null,
                'created_by' => $actorId,
            ]);

            if (! $po) {
                // Direct bill (goods received without a purchase order): book it now
                // Dr Inventory / Cr Accounts Payable (supplier).
                try {
                    $voucher = $this->ledger->post(
                        [
                            [
                                'account_id' => $this->ledger->accountFor('inventory')->id,
                                'debit' => $amount, 'credit' => 0,
                                'party_type' => 'supplier', 'party_id' => $supplier->id,
                                'memo' => 'Bill '.$bill->bill_no,
                            ],
                            [
                                'account_id' => $this->ledger->accountFor('payable')->id,
                                'debit' => 0, 'credit' => $amount,
                                'party_type' => 'supplier', 'party_id' => $supplier->id,
                                'memo' => 'Bill '.$bill->bill_no.' — '.$supplier->name,
                            ],
                        ],
                        'journal',
                        $billDate,
                        'Supplier bill '.$bill->bill_no.' — '.$supplier->name,
                        $bill->bill_no,
                        'supplier_bill:'.$bill->id,
                        $actorId,
                        'supplier_bill'
                    );
                } catch (AccountsException $e) {
                    throw new SupplyChainException($e->getMessage());
                }
                $bill->forceFill(['voucher_id' => $voucher->id])->save();
            }

            return $bill->refresh()->load(['supplier', 'purchaseOrder']);
        });
    }

    /** Delete an unpaid bill (no payment rows may exist). A direct bill's voucher is voided first. */
    public function deleteBill(SupplierBill $bill, ?int $actorId = null): void
    {
        DB::transaction(function () use ($bill, $actorId): void {
            $bill = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();

            if (SupplierPayment::query()->where('supplier_bill_id', $bill->id)->exists()) {
                throw new SupplyChainException('Bill '.$bill->bill_no.' has payments recorded against it — void those payments first.');
            }

            if ($bill->voucher_id) {
                $voucher = Voucher::query()->find($bill->voucher_id);
                if ($voucher && $voucher->status !== Voucher::STATUS_VOID) {
                    try {
                        $this->ledger->void($voucher, $actorId, 'Supplier bill '.$bill->bill_no.' deleted');
                    } catch (AccountsException $e) {
                        throw new SupplyChainException($e->getMessage());
                    }
                }
            }

            $bill->delete();
        });
    }

    /* ================================================================== payments */

    /**
     * @param  array{supplier_id: int, supplier_bill_id?: ?int, date: string, amount: float|string,
     *               method: string, reference?: ?string, note?: ?string}  $data
     */
    public function recordPayment(array $data, ?int $actorId = null): SupplierPayment
    {
        return DB::transaction(function () use ($data, $actorId): SupplierPayment {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail((int) $data['supplier_id']);
            $amount = round((float) $data['amount'], 2);
            $bill = null;

            if (! empty($data['supplier_bill_id'])) {
                $bill = SupplierBill::query()->whereKey((int) $data['supplier_bill_id'])->lockForUpdate()->first();
                if (! $bill) {
                    throw new SupplyChainException('The selected bill no longer exists.');
                }
                if ((int) $bill->supplier_id !== (int) $supplier->id) {
                    throw new SupplyChainException('Bill '.$bill->bill_no.' belongs to a different supplier.');
                }
                $due = $bill->dueAmount();
                if ($due <= 0.004) {
                    throw new SupplyChainException('Bill '.$bill->bill_no.' is already fully paid.');
                }
                if ($amount > $due + 0.004) {
                    throw new SupplyChainException('Payment cannot exceed the bill due of '.Money::format($due).' for '.$bill->bill_no.'.');
                }
            }

            if ($amount <= 0) {
                throw new SupplyChainException('Enter a payment amount greater than zero.');
            }

            $date = Carbon::parse($data['date'])->toDateString();
            $method = array_key_exists((string) $data['method'], SupplierPayment::METHODS) ? (string) $data['method'] : 'cash';

            $payment = SupplierPayment::query()->create([
                'payment_no' => $this->nextNumber('SP', SupplierPayment::class, 'payment_no'),
                'supplier_id' => $supplier->id,
                'supplier_bill_id' => $bill?->id,
                'purchase_order_id' => $bill?->purchase_order_id,
                'date' => $date,
                'amount' => $amount,
                'method' => $method,
                'reference' => ($data['reference'] ?? null) ?: null,
                'note' => ($data['note'] ?? null) ?: null,
                'created_by' => $actorId,
            ]);

            $creditRole = $method === 'cash' ? 'cash' : 'bank';

            try {
                $voucher = $this->ledger->post(
                    [
                        [
                            'account_id' => $this->ledger->accountFor('payable')->id,
                            'debit' => $amount, 'credit' => 0,
                            'party_type' => 'supplier', 'party_id' => $supplier->id,
                            'memo' => 'Payment '.$payment->payment_no.($bill ? ' — '.$bill->bill_no : ' — advance'),
                        ],
                        [
                            'account_id' => $this->ledger->accountFor($creditRole)->id,
                            'debit' => 0, 'credit' => $amount,
                            'memo' => 'Paid to '.$supplier->name.' — '.$payment->methodLabel(),
                        ],
                    ],
                    'payment',
                    $date,
                    'Supplier payment '.$payment->payment_no.' — '.$supplier->name.($bill ? ' · '.$bill->bill_no : ' (advance)'),
                    $payment->reference ?: ($bill?->bill_no ?: $payment->payment_no),
                    'supplier_payment:'.$payment->id,
                    $actorId,
                    'supplier_payment'
                );
            } catch (AccountsException $e) {
                throw new SupplyChainException($e->getMessage());
            }

            $payment->forceFill(['voucher_id' => $voucher->id])->save();

            if ($bill) {
                $bill->refreshPaymentState();
            }
            if ($payment->purchase_order_id) {
                $this->syncPurchaseOrderPaid((int) $payment->purchase_order_id);
            }

            return $payment->refresh()->load(['supplier', 'bill']);
        });
    }

    /** Void a payment: reverse its voucher, keep the row, recalculate the bill and the purchase order. */
    public function voidPayment(SupplierPayment $payment, ?int $actorId = null, ?string $reason = null): SupplierPayment
    {
        return DB::transaction(function () use ($payment, $actorId, $reason): SupplierPayment {
            $payment = SupplierPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->voided_at !== null) {
                throw new SupplyChainException('Payment '.$payment->payment_no.' is already void.');
            }

            if ($payment->voucher_id) {
                $voucher = Voucher::query()->find($payment->voucher_id);
                if ($voucher && $voucher->status !== Voucher::STATUS_VOID) {
                    try {
                        $this->ledger->void($voucher, $actorId, $reason ?: 'Supplier payment '.$payment->payment_no.' voided');
                    } catch (AccountsException $e) {
                        throw new SupplyChainException($e->getMessage());
                    }
                }
            }

            $payment->forceFill(['voided_at' => now(), 'voided_by' => $actorId])->save();

            if ($payment->supplier_bill_id) {
                $bill = SupplierBill::query()->find($payment->supplier_bill_id);
                if ($bill) {
                    $bill->refreshPaymentState();
                }
            }
            if ($payment->purchase_order_id) {
                $this->syncPurchaseOrderPaid((int) $payment->purchase_order_id);
            }

            return $payment->refresh();
        });
    }

    /* ================================================================== internals */

    /** purchase_orders.paid_amount = non-voided payments allocated to the PO (through its bills). */
    public function syncPurchaseOrderPaid(int $purchaseOrderId): void
    {
        $paid = round((float) SupplierPayment::query()
            ->where('purchase_order_id', $purchaseOrderId)
            ->whereNull('voided_at')
            ->sum('amount'), 2);

        PurchaseOrder::query()->whereKey($purchaseOrderId)->update(['paid_amount' => $paid]);
    }

    /** Sequential document number: PREFIX-YYYY-00001 (same scheme as PO / TR numbers). */
    private function nextNumber(string $prefix, string $modelClass, string $column): string
    {
        $year = Clock::now()->year;
        $like = $prefix.'-'.$year.'-%';
        $last = $modelClass::query()->where($column, 'like', $like)->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr((string) $last, strrpos((string) $last, '-') + 1)) + 1 : 1;

        return sprintf('%s-%s-%05d', $prefix, $year, $seq);
    }
}
