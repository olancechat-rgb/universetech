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
 * Admin → Accounts → Vouchers (Phase 14).
 * Posted vouchers are read-only — a mistake is corrected by voiding it (reversal voucher).
 */
class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $types = config('accounts.types');
        $type = (string) $request->query('type');
        $status = (string) $request->query('status');
        $q = trim((string) $request->query('q'));
        $from = $this->dateOr($request->query('from'), null);
        $to = $this->dateOr($request->query('to'), null);
        $branchId = (int) $request->query('branch', 0);

        $query = Voucher::query()->withCount('lines')->with(['creator:id,name', 'branch:id,name,code']);

        if ($type !== '' && array_key_exists($type, $types)) {
            $query->where('type', $type);
        }
        if (in_array($status, [Voucher::STATUS_POSTED, Voucher::STATUS_VOID], true)) {
            $query->where('status', $status);
        }
        if ($branchId > 0) {
            $query->where('branch_id', $branchId);
        }
        if ($from !== null) {
            $query->where('date', '>=', $from);
        }
        if ($to !== null) {
            $query->where('date', '<=', $to);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('voucher_no', 'like', '%'.$q.'%')
                    ->orWhere('reference', 'like', '%'.$q.'%')
                    ->orWhere('narration', 'like', '%'.$q.'%');
            });
        }

        $vouchers = $query->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.accounts.vouchers.index', [
            'vouchers' => $vouchers,
            'types' => $types,
            'type' => $type,
            'status' => $status,
            'search' => $q,
            'from' => $from ?? '',
            'to' => $to ?? '',
            'branchId' => $branchId,
            'branches' => Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Request $request): View
    {
        $types = config('accounts.types');
        $type = (string) $request->query('type');
        if (! array_key_exists($type, $types)) {
            $type = 'journal';
        }

        return view('admin.accounts.vouchers.create', [
            'types' => $types,
            'accounts' => Account::query()->active()->orderBy('code')->get(),
            'type' => $type,
            'today' => Clock::now()->format('Y-m-d'),
            'presetAccount' => (int) $request->query('account', 0),
            'branches' => Warehouse::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'code', 'type']),
        ]);
    }

    public function store(Request $request, LedgerService $ledger): RedirectResponse
    {
        $types = array_keys((array) config('accounts.types'));

        $data = $request->validate([
            'type' => ['required', Rule::in($types)],
            'date' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:80'],
            'branch_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'narration' => ['required', 'string', 'max:300'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['nullable', 'integer'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:200'],
        ], [
            'narration.required' => 'Write a short narration describing this voucher.',
            'lines.required' => 'Add at least two voucher lines (one debit and one credit).',
            'lines.min' => 'A voucher needs at least two lines (one debit and one credit).',
        ]);

        $date = Clock::parseLocalDate($data['date'])?->format('Y-m-d') ?? Clock::now()->format('Y-m-d');

        $lines = [];
        foreach ($data['lines'] as $row) {
            $debit = round((float) ($row['debit'] ?? 0), 2);
            $credit = round((float) ($row['credit'] ?? 0), 2);
            if ($debit == 0.0 && $credit == 0.0) {
                continue;
            }
            $lines[] = [
                'account_id' => ! empty($row['account_id']) ? (int) $row['account_id'] : null,
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $row['memo'] ?? null,
            ];
        }

        try {
            $voucher = $ledger->post(
                $lines,
                $data['type'],
                $date,
                $data['narration'],
                $data['reference'] ?? null,
                null,
                auth('admin')->id(),
                'manual',
                ! empty($data['branch_id']) ? (int) $data['branch_id'] : null
            );
        } catch (AccountsException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('accounts.voucher.posted', auth('admin')->id(), ['voucher_no' => $voucher->voucher_no, 'type' => $voucher->type, 'total' => (float) $voucher->total_amount]);

        return redirect()->route('admin.accounts.vouchers.show', $voucher)->with('success', $voucher->typeLabel().' '.$voucher->voucher_no.' posted.');
    }

    public function show(Voucher $voucher): View
    {
        $voucher->load(['lines.account', 'creator:id,name', 'branch:id,name,code', 'voidOf:id,voucher_no,date', 'reversal:id,voucher_no,void_of_id']);

        return view('admin.accounts.vouchers.show', [
            'voucher' => $voucher,
        ]);
    }

    public function void(Request $request, Voucher $voucher, LedgerService $ledger): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $reversal = $ledger->void($voucher, auth('admin')->id(), $data['reason'] ?? null);
        } catch (AccountsException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('accounts.voucher.voided', auth('admin')->id(), ['voucher_no' => $voucher->voucher_no, 'reversal_no' => $reversal->voucher_no]);

        return redirect()->route('admin.accounts.vouchers.show', $voucher)
            ->with('success', $voucher->voucher_no.' voided — reversal '.$reversal->voucher_no.' posted.');
    }

    private function dateOr(mixed $value, ?string $default): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return $value !== '' ? (Clock::parseLocalDate($value)?->format('Y-m-d') ?? $default) : $default;
    }
}
