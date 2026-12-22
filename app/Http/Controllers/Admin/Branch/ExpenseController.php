<?php

namespace App\Http\Controllers\Admin\Branch;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Voucher;
use App\Models\Warehouse;
use App\Services\Accounts\AccountsException;
use App\Services\Accounts\LedgerService;
use App\Services\Branch\BranchReportService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Branch & Hub Network → Branch Expenses (Phase 19).
 *
 * A branch expense is a payment voucher tagged with branch_id:
 *   Dr expense account   /   Cr cash / bank account
 * These branch-tagged vouchers feed the Branch Profit & Loss page.
 */
class ExpenseController extends Controller
{
    public function __construct(private readonly BranchReportService $reports)
    {
    }

    public function index(Request $request, LedgerService $ledger): View
    {
        [$from, $to] = $this->reports->range($request->query('from'), $request->query('to'));
        $branchId = (int) $request->query('branch', 0);
        $accountId = (int) $request->query('account', 0);

        $branches = Warehouse::query()
            ->orderByRaw("CASE WHEN type = 'hub' THEN 1 ELSE 0 END")
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type']);
        if ($branchId > 0 && ! $branches->contains('id', $branchId)) {
            $branchId = 0;
        }

        $cogsId = $this->reports->cogsAccountId();

        $expenses = Voucher::query()
            ->whereNotNull('branch_id')
            ->where('type', 'payment')
            ->whereHas('lines', function ($w) use ($accountId, $cogsId) {
                $w->whereHas('account', function ($a) use ($accountId, $cogsId) {
                    $a->where('type', Account::TYPE_EXPENSE);
                    if ($cogsId) {
                        $a->where('id', '!=', $cogsId); // COGS is computed from the cost snapshot — not an operating expense
                    }
                    if ($accountId > 0) {
                        $a->where('id', $accountId);
                    }
                });
            })
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('date', [$from, $to])
            ->with(['lines.account', 'branch:id,name,code', 'creator:id,name'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $expenseAccounts = Account::query()->active()->where('type', Account::TYPE_EXPENSE)
            ->when($cogsId, fn ($q) => $q->where('id', '!=', $cogsId))
            ->orderBy('code')->get();
        $payFrom = Account::query()->active()->where(function ($w) {
            $w->where('is_cash', true)->orWhere('is_bank', true);
        })->orderByDesc('is_cash')->orderBy('code')->get();

        $range = $this->reports->expenseBreakdown($from, $to, $branchId ?: null);
        $month = $this->reports->expenseBreakdown(Clock::now()->startOfMonth()->format('Y-m-d'), Clock::now()->format('Y-m-d'), $branchId ?: null);

        return view('admin.branches.expenses.index', [
            'expenses' => $expenses,
            'branches' => $branches,
            'branchId' => $branchId,
            'accountId' => $accountId,
            'expenseAccounts' => $expenseAccounts,
            'payFrom' => $payFrom,
            'from' => $from,
            'to' => $to,
            'rangeTotal' => $range['total'],
            'monthTotal' => $month['total'],
            'cogsAccountId' => $cogsId,
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    public function store(Request $request, LedgerService $ledger): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'branch_id' => ['required', 'integer', 'exists:warehouses,id'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('type', Account::TYPE_EXPENSE)->where('is_active', 1)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'paid_from' => ['required', 'integer', Rule::exists('accounts', 'id')->where('is_active', 1)],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:250'],
        ], [
            'branch_id.required' => 'Pick the branch or hub this expense belongs to.',
            'branch_id.exists' => 'Pick a valid branch or hub.',
            'account_id.required' => 'Pick the expense account (what the money was spent on).',
            'account_id.exists' => 'Pick an active expense account.',
            'paid_from.required' => 'Pick the cash or bank account the money was paid from.',
            'amount.min' => 'Enter an amount greater than zero.',
        ]);

        $expenseAccount = Account::query()->find($data['account_id']);
        $paidFrom = Account::query()->find($data['paid_from']);
        $branch = Warehouse::query()->find($data['branch_id']);

        if (! $expenseAccount || $expenseAccount->type !== Account::TYPE_EXPENSE) {
            return back()->withInput()->with('error', 'Pick an expense account — expenses can only be booked to expense accounts.');
        }
        if ((int) $expenseAccount->id === $this->reports->cogsAccountId()) {
            return back()->withInput()->with('error', 'Cost of Goods Sold is calculated automatically from the cost snapshot — pick an operating expense account (rent, utilities, …) instead.');
        }
        if (! $paidFrom || ! ($paidFrom->is_cash || $paidFrom->is_bank)) {
            return back()->withInput()->with('error', 'Expenses are paid from a cash or bank account — pick one of those.');
        }
        if (! $branch) {
            return back()->withInput()->with('error', 'Pick the branch or hub this expense belongs to.');
        }

        $date = Clock::parseLocalDate($data['date'])?->format('Y-m-d') ?? Clock::now()->format('Y-m-d');
        $amount = round((float) $data['amount'], 2);
        $note = isset($data['note']) ? trim((string) $data['note']) : '';

        try {
            $voucher = $ledger->post(
                [
                    ['account_id' => $expenseAccount->id, 'debit' => $amount, 'credit' => 0, 'memo' => $note !== '' ? $note : $expenseAccount->name],
                    ['account_id' => $paidFrom->id, 'debit' => 0, 'credit' => $amount, 'memo' => 'Paid — '.$expenseAccount->name],
                ],
                'payment',
                $date,
                $note !== '' ? $note : 'Branch expense — '.$expenseAccount->name.' · '.$branch->name,
                $data['reference'] ?? null,
                null,
                auth('admin')->id(),
                'expense',
                $branch->id
            );
        } catch (AccountsException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('branch.expense.recorded', auth('admin')->id(), [
            'voucher_no' => $voucher->voucher_no, 'branch' => $branch->code, 'account' => $expenseAccount->name, 'amount' => $amount,
        ]);

        return redirect()->route('admin.branches.expenses', ['branch' => $branch->id])
            ->with('success', 'Branch expense recorded — '.$voucher->typeLabel().' '.$voucher->voucher_no.' · '.$expenseAccount->name.' · '.$branch->name.' · '.\App\Support\Money::format($amount).'.');
    }
}
