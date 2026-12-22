<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\Accounts\LedgerService;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin → Accounts → Reports (Phase 14): Cash & Bank book, Ledger statement, Trial Balance,
 * Profit & Loss, Balance Sheet, Day Book.
 */
class ReportController extends Controller
{
    /** Cash & Bank Books — one cash/bank account, date range, running balance. */
    public function cashBank(Request $request, LedgerService $ledger): View
    {
        $accounts = Account::query()
            ->where(fn ($w) => $w->where('is_cash', true)->orWhere('is_bank', true))
            ->orderByDesc('is_cash')
            ->orderBy('code')
            ->get();

        $requested = (int) $request->query('account', 0);
        $account = $accounts->firstWhere('id', $requested) ?? $accounts->first();

        [$from, $to] = $this->range($request);
        $statement = ($account && $from && $to) ? $ledger->ledger($account, $from, $to) : null;

        $balances = $ledger->balancesByAccount();
        $today = Clock::now()->format('Y-m-d');

        return view('admin.accounts.reports.cash-bank', [
            'accounts' => $accounts,
            'account' => $account,
            'statement' => $statement,
            'balances' => $balances,
            'from' => $from,
            'to' => $to,
            'today' => $today,
        ]);
    }

    /** Ledger statement of any account. */
    public function ledger(Request $request, LedgerService $ledger): View
    {
        $accounts = Account::query()->orderBy('code')->get();
        $requested = (int) $request->query('account', 0);
        $account = $requested > 0 ? $accounts->firstWhere('id', $requested) : null;

        [$from, $to] = $this->range($request);
        $statement = ($account && $from && $to) ? $ledger->ledger($account, $from, $to) : null;

        return view('admin.accounts.reports.ledger', [
            'accounts' => $accounts,
            'account' => $account,
            'statement' => $statement,
            'from' => $from,
            'to' => $to,
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    /** Trial Balance as of a date. */
    public function trial(Request $request, LedgerService $ledger): View
    {
        $asOf = $this->dateOr($request->query('as_of'), Clock::now()->format('Y-m-d'));
        $data = $ledger->trialBalance($asOf);

        return view('admin.accounts.reports.trial', [
            'data' => $data,
            'asOf' => $asOf,
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    /** Profit & Loss for a period. */
    public function profitLoss(Request $request, LedgerService $ledger): View
    {
        [$from, $to] = $this->range($request);
        $data = $ledger->profitLoss($from, $to);

        return view('admin.accounts.reports.pl', [
            'data' => $data,
            'from' => $from,
            'to' => $to,
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    /** Balance Sheet as of a date. */
    public function balanceSheet(Request $request, LedgerService $ledger): View
    {
        $asOf = $this->dateOr($request->query('as_of'), Clock::now()->format('Y-m-d'));
        $data = $ledger->balanceSheet($asOf);

        return view('admin.accounts.reports.bs', [
            'data' => $data,
            'asOf' => $asOf,
            'today' => Clock::now()->format('Y-m-d'),
        ]);
    }

    /** Day Book — every voucher of one date. */
    public function dayBook(Request $request, LedgerService $ledger): View
    {
        $date = $this->dateOr($request->query('date'), Clock::now()->format('Y-m-d'));
        $vouchers = $ledger->dayBook($date);

        return view('admin.accounts.reports.daybook', [
            'vouchers' => $vouchers,
            'date' => $date,
            'today' => Clock::now()->format('Y-m-d'),
            'total' => round((float) $vouchers->sum('total_amount'), 2),
        ]);
    }

    /* ------------------------------------------------------------------ helpers */

    /** @return array{0: ?string, 1: ?string} */
    private function range(Request $request): array
    {
        $today = Clock::now()->format('Y-m-d');
        $monthStart = Clock::now()->startOfMonth()->format('Y-m-d');

        $from = $this->dateOr($request->query('from'), $monthStart);
        $to = $this->dateOr($request->query('to'), $today);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function dateOr(mixed $value, string $default): string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? (Clock::parseLocalDate($value)?->format('Y-m-d') ?? $default) : $default;
    }
}
