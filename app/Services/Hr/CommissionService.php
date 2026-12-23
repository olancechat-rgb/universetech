<?php

namespace App\Services\Hr;

use App\Models\CommissionEntry;
use App\Models\CommissionRule;
use App\Models\Employee;
use App\Models\Order;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Models\PosReturn;
use App\Models\Product;
use App\Support\Clock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Staff sales commission engine (Phase 21).
 *
 *   resolveRule()        pick the winning rule for a product on a date:
 *                        scope precedence product → brand → category → all,
 *                        inside a scope: highest priority, then newest.
 *   recordSale()         one positive ledger row per sold POS line (status earned)
 *   reverseReturn()      one negative "clawback" row per returned line (status reversed,
 *                        reversal_of_id → the original row); partial returns take a
 *                        proportional share of the original commission, the last return
 *                        takes the exact remainder so the net can never drift by a paisa.
 *   pendingForPayroll()  SUM of unpaid rows (earned / approved / reversed, payroll_id NULL,
 *                        entry_date <= month end) → payroll_items.commission
 *   linkForPayroll()     at payroll finalize: stamp payroll_id on every picked row
 *   settleItem()         at markPaid: those rows become status paid (+ settled_at)
 *   releasePayroll()     back to draft / delete draft: clear payroll_id on unsettled rows
 *   statement()          staff sales leaderboard for one month
 *
 * The ledger is signed — net commission = SUM(commission_amount); nothing is ever deleted.
 */
class CommissionService
{
    /* ------------------------------------------------------------------ rule resolution */

    /** Winning rule for a product on a local date (Y-m-d, default today), or null. */
    public function resolveRule(Product $product, ?string $date = null): ?CommissionRule
    {
        $date = $date ?: Clock::now()->format('Y-m-d');

        $rules = CommissionRule::query()
            ->where('is_active', true)
            ->where(function ($q) use ($date) {
                $q->whereNull('starts_at')->orWhereDate('starts_at', '<=', $date);
            })
            ->where(function ($q) use ($date) {
                $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', $date);
            })
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        $first = function (string $scope, ?int $scopeId) use ($rules): ?CommissionRule {
            return $rules->first(fn (CommissionRule $r): bool => $r->scope === $scope && (int) $r->scope_id === (int) $scopeId);
        };

        if ($product->id) {
            $hit = $first(CommissionRule::SCOPE_PRODUCT, (int) $product->id);
            if ($hit) {
                return $hit;
            }
        }
        if ($product->brand_id) {
            $hit = $first(CommissionRule::SCOPE_BRAND, (int) $product->brand_id);
            if ($hit) {
                return $hit;
            }
        }
        if ($product->category_id) {
            $hit = $first(CommissionRule::SCOPE_CATEGORY, (int) $product->category_id);
            if ($hit) {
                return $hit;
            }
        }

        return $first(CommissionRule::SCOPE_ALL, null);
    }

    /* ------------------------------------------------------------------ sale */

    /**
     * Create the positive ("earned") commission rows for a freshly completed POS sale.
     *
     * @param  array<int, array{item: \App\Models\OrderItem, product: Product, qty: int, line_total: float}>  $lines
     * @return array<int, CommissionEntry>
     */
    public function recordSale(Order $order, ?Employee $employee, array $lines): array
    {
        if (! $employee || ! $employee->is_sales_staff || $lines === []) {
            return [];
        }

        $date = $order->placed_at ? Clock::display($order->placed_at, 'Y-m-d') : Clock::now()->format('Y-m-d');
        $subtotal = round((float) $order->subtotal, 2);
        $discount = round((float) $order->discount, 2);

        $created = [];
        foreach ($lines as $line) {
            $product = $line['product'] ?? null;
            $item = $line['item'] ?? null;
            $qty = (int) ($line['qty'] ?? 0);
            $lineTotal = round((float) ($line['line_total'] ?? 0), 2);
            if (! $product instanceof Product || ! $item instanceof \App\Models\OrderItem || $qty <= 0) {
                continue;
            }

            $rule = $this->resolveRule($product, $date);
            if (! $rule) {
                continue;
            }

            // Net line value: the order-level discount is spread over the lines by value.
            $share = $subtotal > 0 ? round($discount * $lineTotal / $subtotal, 2) : 0.0;
            $net = round(max(0.0, $lineTotal - $share), 2);

            $amount = $rule->type === CommissionRule::TYPE_FIXED
                ? round((float) $rule->rate * $qty, 2)
                : round($net * (float) $rule->rate / 100, 2);

            if ($amount <= 0) {
                continue;
            }

            $created[] = CommissionEntry::query()->create([
                'employee_id' => $employee->id,
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'product_id' => $product->id,
                'warehouse_id' => $order->warehouse_id,
                'rule_id' => $rule->id,
                'qty' => $qty,
                'sale_amount' => $net,
                'type' => $rule->type,
                'rate' => $rule->rate,
                'commission_amount' => $amount,
                'status' => CommissionEntry::STATUS_EARNED,
                'entry_date' => $date,
                'created_by' => $order->created_by,
                'note' => $rule->name,
            ]);
        }

        return $created;
    }

    /* ------------------------------------------------------------------ return (clawback) */

    /**
     * Claw back commission for returned POS lines.
     *
     * @param  array<int|string, int>  $lines  order_item_id => returned qty
     * @return array<int, CommissionEntry>  the negative rows created
     */
    public function reverseReturn(PosReturn $return, Order $order, array $lines): array
    {
        $wanted = [];
        foreach ($lines as $itemId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $wanted[(int) $itemId] = $qty;
            }
        }
        if ($wanted === []) {
            return [];
        }

        $originals = CommissionEntry::query()
            ->where('order_id', $order->id)
            ->whereIn('order_item_id', array_keys($wanted))
            ->whereNull('reversal_of_id')
            ->where('commission_amount', '>', 0)
            ->orderBy('id')
            ->get()
            ->groupBy('order_item_id');

        if ($originals->isEmpty()) {
            return [];
        }

        $date = $return->returned_at ? Clock::display($return->returned_at, 'Y-m-d') : Clock::now()->format('Y-m-d');
        $created = [];

        foreach ($originals as $orderItemId => $rows) {
            $remainingQty = (int) ($wanted[$orderItemId] ?? 0);

            foreach ($rows as $orig) {
                if ($remainingQty <= 0) {
                    break;
                }

                $alreadyQty = (int) abs((float) CommissionEntry::query()->where('reversal_of_id', $orig->id)->sum('qty'));
                $openQty = (int) $orig->qty - $alreadyQty;
                if ($openQty <= 0) {
                    continue;
                }

                $qty = min($remainingQty, $openQty);
                $remainingQty -= $qty;

                $reversedAmount = (float) CommissionEntry::query()->where('reversal_of_id', $orig->id)->sum('commission_amount'); // negative
                $reversedSale = (float) CommissionEntry::query()->where('reversal_of_id', $orig->id)->sum('sale_amount'); // negative
                $openAmount = round((float) $orig->commission_amount + $reversedAmount, 2); // + because reversedAmount is negative
                $openSale = round((float) $orig->sale_amount + $reversedSale, 2);

                $full = ($alreadyQty + $qty) >= (int) $orig->qty;
                if ($full) {
                    $amount = $openAmount;
                    $sale = $openSale;
                } else {
                    $amount = min($openAmount, round((float) $orig->commission_amount * $qty / max(1, (int) $orig->qty), 2));
                    $sale = min($openSale, round((float) $orig->sale_amount * $qty / max(1, (int) $orig->qty), 2));
                }
                $amount = round($amount, 2);
                $sale = round($sale, 2);

                if ($amount <= 0) {
                    continue;
                }

                $created[] = CommissionEntry::query()->create([
                    'employee_id' => $orig->employee_id,
                    'order_id' => $orig->order_id,
                    'order_item_id' => $orig->order_item_id,
                    'product_id' => $orig->product_id,
                    'warehouse_id' => $orig->warehouse_id,
                    'rule_id' => $orig->rule_id,
                    'qty' => -$qty,
                    'sale_amount' => -$sale,
                    'type' => $orig->type,
                    'rate' => $orig->rate,
                    'commission_amount' => -$amount,
                    'status' => CommissionEntry::STATUS_REVERSED,
                    'entry_date' => $date,
                    'reversal_of_id' => $orig->id,
                    'created_by' => $return->created_by,
                    'note' => 'Return '.$return->return_no,
                ]);
            }
        }

        return $created;
    }

    /* ------------------------------------------------------------------ payroll hooks */

    /** Unpaid commission for an employee up to the payroll month end (all open rows, payroll_id NULL). */
    public function pendingForPayroll(int $employeeId, string $monthEndDate): float
    {
        return round((float) CommissionEntry::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', CommissionEntry::OPEN_STATUSES)
            ->whereNull('payroll_id')
            ->whereDate('entry_date', '<=', $monthEndDate)
            ->sum('commission_amount'), 2);
    }

    /** Unpaid rows that a payroll run would pick up for an employee (used at finalize). */
    public function openEntriesFor(int $employeeId, string $monthEndDate): Collection
    {
        return CommissionEntry::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', CommissionEntry::OPEN_STATUSES)
            ->whereNull('payroll_id')
            ->whereDate('entry_date', '<=', $monthEndDate)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Lock the open commission rows into a payroll run (called at finalize).
     *
     * @return int number of rows linked
     */
    public function linkForPayroll(Payroll $payroll, string $monthEndDate): int
    {
        $count = 0;
        foreach ($payroll->items()->pluck('employee_id') as $employeeId) {
            $count += CommissionEntry::query()
                ->where('employee_id', $employeeId)
                ->whereIn('status', CommissionEntry::OPEN_STATUSES)
                ->whereNull('payroll_id')
                ->whereDate('entry_date', '<=', $monthEndDate)
                ->update(['payroll_id' => $payroll->id, 'updated_at' => now()]);
        }

        return $count;
    }

    /** Release every unsettled row linked to a payroll run (draft recalculate / delete). */
    public function releasePayroll(Payroll $payroll): int
    {
        return CommissionEntry::query()
            ->where('payroll_id', $payroll->id)
            ->where('status', '!=', CommissionEntry::STATUS_PAID)
            ->update(['payroll_id' => null, 'updated_at' => now()]);
    }

    /** Mark the rows of one payslip line as settled (called when the employee is marked paid). */
    public function settleItem(Payroll $payroll, PayrollItem $item): int
    {
        // Earned / approved rows become "paid"; clawback rows keep their "reversed" marker
        // and only get settled_at (payroll_id is already stamped at finalize).
        $paid = CommissionEntry::query()
            ->where('payroll_id', $payroll->id)
            ->where('employee_id', $item->employee_id)
            ->whereNotIn('status', [CommissionEntry::STATUS_PAID, CommissionEntry::STATUS_REVERSED])
            ->update([
                'status' => CommissionEntry::STATUS_PAID,
                'settled_at' => now(),
                'updated_at' => now(),
            ]);

        CommissionEntry::query()
            ->where('payroll_id', $payroll->id)
            ->where('employee_id', $item->employee_id)
            ->where('status', CommissionEntry::STATUS_REVERSED)
            ->whereNull('settled_at')
            ->update(['settled_at' => now(), 'updated_at' => now()]);

        return $paid;
    }

    /* ------------------------------------------------------------------ statement */

    /**
     * Staff sales statement / leaderboard for one month (YYYY-MM).
     *
     * @return array{month: string, month_label: string, start: string, end: string, rows: array<int, array<string, mixed>>, totals: array<string, float|int>}
     */
    public function statement(string $month): array
    {
        $bounds = Payroll::monthBounds($month);
        if (! $bounds) {
            $month = Clock::now()->format('Y-m');
            $bounds = Payroll::monthBounds($month);
        }
        [$start, $end] = $bounds;
        $from = $start->format('Y-m-d');
        $to = $end->format('Y-m-d');

        $agg = CommissionEntry::query()
            ->whereBetween('entry_date', [$from, $to])
            ->groupBy('employee_id')
            ->selectRaw('employee_id, SUM(qty) as units, SUM(sale_amount) as sales, SUM(commission_amount) as commission')
            ->selectRaw('SUM(CASE WHEN settled_at IS NOT NULL THEN commission_amount ELSE 0 END) as paid')
            ->selectRaw('SUM(CASE WHEN settled_at IS NULL THEN commission_amount ELSE 0 END) as pending')
            ->selectRaw('SUM(CASE WHEN status = ? THEN commission_amount ELSE 0 END) as reversed', [CommissionEntry::STATUS_REVERSED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN qty ELSE 0 END) as returned_units', [CommissionEntry::STATUS_REVERSED])
            ->get()
            ->keyBy('employee_id');

        // Everything still unpaid up to this month end (carried from earlier months too).
        $outstanding = CommissionEntry::query()
            ->whereIn('status', CommissionEntry::OPEN_STATUSES)
            ->whereNull('payroll_id')
            ->whereDate('entry_date', '<=', $to)
            ->groupBy('employee_id')
            ->selectRaw('employee_id, SUM(commission_amount) as amt')
            ->pluck('amt', 'employee_id');

        $employees = Employee::query()
            ->whereIn('id', $agg->keys()->all())
            ->with('warehouse:id,name')
            ->get(['id', 'employee_code', 'name', 'warehouse_id', 'designation_id'])
            ->keyBy('id');

        $rows = [];
        foreach ($agg as $employeeId => $a) {
            $emp = $employees->get((int) $employeeId);
            $rows[] = [
                'employee_id' => (int) $employeeId,
                'name' => $emp?->name ?? 'Employee #'.$employeeId,
                'code' => $emp?->employee_code ?? '—',
                'warehouse' => $emp?->warehouse?->name ?? '—',
                'units' => (int) $a->units,
                'returned_units' => (int) abs((float) $a->returned_units),
                'sales' => round((float) $a->sales, 2),
                'commission' => round((float) $a->commission, 2),
                'paid' => round((float) $a->paid, 2),
                'pending' => round((float) $a->pending, 2),
                'reversed' => round((float) $a->reversed, 2),
                'outstanding' => round((float) ($outstanding[$employeeId] ?? 0), 2),
            ];
        }

        usort($rows, fn (array $x, array $y): int => [$y['commission'], $y['sales'], $x['employee_id']] <=> [$x['commission'], $x['sales'], $y['employee_id']]);
        foreach ($rows as $i => &$row) {
            $row['rank'] = $i + 1;
        }
        unset($row);

        $totals = ['units' => 0, 'returned_units' => 0, 'sales' => 0.0, 'commission' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'reversed' => 0.0, 'outstanding' => 0.0];
        foreach ($rows as $r) {
            foreach ($totals as $k => $_) {
                $totals[$k] += $r[$k];
            }
        }
        foreach ($totals as $k => $v) {
            $totals[$k] = in_array($k, ['units', 'returned_units'], true) ? (int) $v : round((float) $v, 2);
        }

        return [
            'month' => $month,
            'month_label' => Payroll::monthLabel($month),
            'start' => $from,
            'end' => $to,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
