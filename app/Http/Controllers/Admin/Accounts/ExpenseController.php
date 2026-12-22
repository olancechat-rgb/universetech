<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Voucher;
use App\Models\Warehouse;
use App\Services\Accounts\AccountsException;
use App\Services\Accounts\LedgerService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Accounts → Expenses (Phase 14).
 * Quick expense form → payment voucher: Dr expense account, Cr cash / bank account.
 */
class ExpenseController extends Controller
{
    public function index(Request $request, LedgerService $ledger): View
    {
        $from = $this->dateOr($request->query('from'), Clock::now()->startOfMonth()->format('Y-m-d'));
        $to = $this->dateOr($request->query('to'), Clock::now()->format('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $accountId = (int) $request->query('account', 0);
        $branchId = (int) $request->query('branch', 0);

        $query = Voucher::query()
            ->where('type', 'payment')
            ->whereHas('lines', function ($w) use ($accountId) {
                $w->where('debit', '>', 0)->whereHas('account', function ($a) use ($accountId) {
                    $a->where('type', Account::TYPE_EXPENSE);
                    if ($accountId > 0) {
                        $a->where('id', $accountId);
                    }
                });
            })
            ->with(['lines.account', 'creator:id,name', 'branch:id,name,code']);

        if ($branchId > 0) {
            $query->where('branch_id', $branchId);
        }
        if ($from !== '') {
            $query->where('date', '>=', $from);
        }
        if ($to !== '') {
            $query->where('date', '<=', $to);
        }

        $expenses = $query->orderByDesc('date')->orderByDesc('id')->paginate(15)->withQueryString();

        $expenseAccounts = Account::query()->active()->where('type', Account::TYPE_EXPENSE)->orderBy('code')->get();
        $payFrom = Account::query()->active()->where(function ($w) {
            $w->where('is_cash', true)->orWhere('is_bank', true);
        })->orderByDesc('is_cash')->orderBy('code')->get();

        $month = $ledger->profitLoss(Clock::now()->startOfMonth()->format('Y-m-d'), Clock::now()->format('Y-m-d'));
        $range = $ledger->profitLoss($from, $to);

        return view('admin.accounts.expenses.index', [
            'expenses' => $expenses,
            'expenseAccounts' => $expenseAccounts,
            'payFrom' => $payFrom,
            'from' => $from,
            'to' => $to,
            'accountId' => $accountId,
            'branchId' => $branchId,
            'branches' => Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code']),
            'monthTotal' => $month['total_expense'],
            'rangeTotal' => $range['total_expense'],
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    public function store(Request $request, LedgerService $ledger): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('type', Account::TYPE_EXPENSE)->where('is_active', 1)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'paid_from' => ['required', 'integer', Rule::exists('accounts', 'id')->where('is_active', 1)],
            'branch_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:250'],
        ], [
            'account_id.required' => 'Pick the expense account (what the money was spent on).',
            'account_id.exists' => 'Pick an active expense account.',
            'paid_from.required' => 'Pick the cash or bank account the money was paid from.',
            'amount.min' => 'Enter an amount greater than zero.',
        ]);

        $expenseAccount = Account::query()->find($data['account_id']);
        $paidFrom = Account::query()->find($data['paid_from']);

        if (! $expenseAccount || $expenseAccount->type !== Account::TYPE_EXPENSE) {
            return back()->withInput()->with('error', 'Pick an expense account — expenses can only be booked to expense accounts.');
        }
        if (! $paidFrom || ! ($paidFrom->is_cash || $paidFrom->is_bank)) {
            return back()->withInput()->with('error', 'Expenses are paid from a cash or bank account — pick one of those.');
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
                $note !== '' ? $note : 'Expense — '.$expenseAccount->name,
                $data['reference'] ?? null,
                null,
                auth('admin')->id(),
                'expense',
                ! empty($data['branch_id']) ? (int) $data['branch_id'] : null
            );
        } catch (AccountsException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('accounts.expense.recorded', auth('admin')->id(), ['voucher_no' => $voucher->voucher_no, 'account' => $expenseAccount->name, 'amount' => $amount]);

        return redirect()->route('admin.accounts.expenses')
            ->with('success', 'Expense recorded — '.$voucher->typeLabel().' '.$voucher->voucher_no.' for '.$expenseAccount->name.'.');
    }

    private function dateOr(mixed $value, string $default): string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? (Clock::parseLocalDate($value)?->format('Y-m-d') ?? $default) : $default;
    }
}
