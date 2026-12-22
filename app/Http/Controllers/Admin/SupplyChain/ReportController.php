<?php

namespace App\Http\Controllers\Admin\SupplyChain;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\SupplyChain\SupplierLedgerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Supply Chain → Supplier Ledger & Ageing (Phase 18).
 * One page: every supplier's billed / paid / due plus the ageing buckets of what we still owe.
 */
class ReportController extends Controller
{
    public function __construct(private readonly SupplierLedgerService $ledger)
    {
    }

    public function ledger(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $only = (string) $request->query('only');
        if (! in_array($only, ['due', 'overdue', 'advance'], true)) {
            $only = '';
        }

        $suppliers = Supplier::query()
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $x->where('name', 'like', '%'.$q.'%')
                        ->orWhere('contact_person', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('country', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'opening_balance', 'payment_terms_days', 'is_active', 'country', 'phone', 'contact_person']);

        $all = $this->ledger->summariesFor($suppliers);

        if ($only === 'due') {
            $suppliers = $suppliers->filter(fn (Supplier $s): bool => $all[$s->id]['balance'] > 0.004)->values();
        } elseif ($only === 'overdue') {
            $suppliers = $suppliers->filter(fn (Supplier $s): bool => $all[$s->id]['overdue'] > 0.004)->values();
        } elseif ($only === 'advance') {
            $suppliers = $suppliers->filter(fn (Supplier $s): bool => $all[$s->id]['advance'] > 0.004)->values();
        }

        $totals = [
            'opening' => 0.0, 'billed' => 0.0, 'paid' => 0.0, 'balance' => 0.0, 'overdue' => 0.0, 'advance' => 0.0,
            'current' => 0.0, 'd1_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd90_plus' => 0.0,
        ];
        foreach ($suppliers as $s) {
            $row = $all[$s->id];
            $totals['opening'] += $row['opening'];
            $totals['billed'] += $row['billed'];
            $totals['paid'] += $row['paid'];
            $totals['balance'] += $row['balance'];
            $totals['overdue'] += $row['overdue'];
            $totals['advance'] += $row['advance'];
            foreach (['current', 'd1_30', 'd31_60', 'd61_90', 'd90_plus'] as $bucket) {
                $totals[$bucket] += $row['ageing'][$bucket];
            }
        }
        $totals = array_map(fn ($v): float => round((float) $v, 2), $totals);

        return view('admin.supplychain.reports.ledger', [
            'suppliers' => $suppliers,
            'summaries' => $all,
            'totals' => $totals,
            'search' => $q,
            'only' => $only,
        ]);
    }
}
