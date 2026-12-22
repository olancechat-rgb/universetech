<?php

namespace App\Http\Controllers\Admin\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Services\Accounts\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Accounts → Chart of Accounts (Phase 14).
 * System accounts keep their code & type locked; name, active flag, opening balance and note stay editable.
 */
class AccountController extends Controller
{
    public function index(LedgerService $ledger): View
    {
        $accounts = Account::query()->orderBy('code')->get();
        $balances = $ledger->balancesByAccount();

        return view('admin.accounts.accounts.index', [
            'grouped' => $accounts->groupBy('type'),
            'balances' => $balances,
            'types' => config('accounts.account_types'),
            'totalAccounts' => $accounts->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.accounts.accounts.form', [
            'account' => new Account([
                'type' => Account::TYPE_ASSET,
                'is_active' => true,
                'opening_balance' => 0,
                'opening_type' => 'debit',
            ]),
            'parents' => Account::query()->orderBy('code')->get(['id', 'code', 'name']),
            'types' => config('accounts.account_types'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = strtoupper(trim($data['code']));
        $data['is_system'] = false;

        $account = Account::query()->create($data);

        ActivityLog::log('accounts.account.created', auth('admin')->id(), ['code' => $account->code, 'name' => $account->name]);

        return redirect()->route('admin.accounts.accounts')
            ->with('success', 'Account '.$account->code.' — '.$account->name.' added to the chart of accounts.');
    }

    public function edit(Account $account): View
    {
        return view('admin.accounts.accounts.form', [
            'account' => $account,
            'parents' => Account::query()->where('id', '!=', $account->id)->orderBy('code')->get(['id', 'code', 'name']),
            'types' => config('accounts.account_types'),
        ]);
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        if ($account->is_system) {
            // Code, type and the cash/bank flags of seeded system accounts are locked.
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
                'opening_type' => ['nullable', Rule::in(['debit', 'credit'])],
                'note' => ['nullable', 'string', 'max:250'],
            ]);

            $account->update([
                'name' => $data['name'],
                'opening_balance' => round((float) ($data['opening_balance'] ?? 0), 2),
                'opening_type' => ($data['opening_type'] ?? null) ?: 'debit',
                'is_active' => $request->boolean('is_active'),
                'note' => $data['note'] ?? null,
            ]);
        } else {
            $data = $this->validated($request, $account);
            $data['code'] = strtoupper(trim($data['code']));
            $account->update($data);
        }

        ActivityLog::log('accounts.account.updated', auth('admin')->id(), ['code' => $account->code, 'name' => $account->name]);

        return redirect()->route('admin.accounts.accounts')->with('success', 'Account '.$account->code.' updated.');
    }

    public function toggle(Account $account): RedirectResponse
    {
        if ($account->is_active && $account->is_cash) {
            $activeCash = Account::query()->where('is_cash', true)->where('is_active', true)->count();
            if ($activeCash <= 1) {
                return back()->with('error', 'Keep at least one cash account active — '.$account->name.' is the only one.');
            }
        }

        $account->update(['is_active' => ! $account->is_active]);

        return back()->with('success', $account->name.' is now '.($account->is_active ? 'active' : 'inactive').'.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Account $ignore = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z][0-9A-Za-z\-]*$/', Rule::unique('accounts', 'code')->ignore($ignore?->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'parent_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'opening_type' => ['nullable', Rule::in(['debit', 'credit'])],
            'note' => ['nullable', 'string', 'max:250'],
        ], [
            'code.regex' => 'Account code may only contain letters, digits and dashes (e.g. 6400 or 6050-A).',
            'code.unique' => 'That account code is already in use.',
        ]);

        if ($ignore && (int) ($data['parent_id'] ?? 0) === $ignore->id) {
            $data['parent_id'] = null;
        }

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'parent_id' => $data['parent_id'] ?? null,
            'is_cash' => $request->boolean('is_cash'),
            'is_bank' => $request->boolean('is_bank'),
            'is_active' => $request->boolean('is_active'),
            'opening_balance' => round((float) ($data['opening_balance'] ?? 0), 2),
            'opening_type' => ($data['opening_type'] ?? null) ?: 'debit',
            'note' => $data['note'] ?? null,
        ];
    }
}
