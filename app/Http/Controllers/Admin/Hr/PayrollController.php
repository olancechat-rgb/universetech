<?php

namespace App\Http\Controllers\Admin\Hr;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payroll;
use App\Models\PayrollItem;
use App\Services\Hr\HrException;
use App\Services\Hr\PayrollService;
use App\Support\Clock;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → HR → Payroll (Phase 15): monthly worksheet draft → finalized → paid, payslips,
 * optional salary voucher in Accounts.
 */
class PayrollController extends Controller
{
    public function index(): View
    {
        $payrolls = Payroll::query()
            ->with('creator:id,name')
            ->withCount('items')
            ->withCount(['items as paid_items_count' => fn ($q) => $q->whereNotNull('paid_at')])
            ->withSum('items', 'net_pay')
            ->orderByDesc('month')
            ->paginate(15);

        return view('admin.hr.payrolls.index', [
            'payrolls' => $payrolls,
            'stats' => [
                'runs' => Payroll::query()->count(),
                'drafts' => Payroll::query()->where('status', Payroll::STATUS_DRAFT)->count(),
                'finalized' => Payroll::query()->where('status', Payroll::STATUS_FINALIZED)->count(),
                'paid' => Payroll::query()->where('status', Payroll::STATUS_PAID)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $now = Clock::now()->startOfMonth();
        $used = Payroll::query()->pluck('month')->all();
        $months = [];

        // Previous 11 months → next month
        for ($i = 11; $i >= -1; $i--) {
            $m = $now->copy()->subMonths($i);
            $key = $m->format('Y-m');
            if (in_array($key, $used, true)) {
                continue;
            }
            $months[$key] = Payroll::monthLabel($key);
        }

        $activeCount = \App\Models\Employee::query()->where('status', \App\Models\Employee::STATUS_ACTIVE)->count();

        return view('admin.hr.payrolls.create', [
            'months' => $months,
            'defaultMonth' => array_key_exists($now->format('Y-m'), $months) ? $now->format('Y-m') : (array_key_first($months) ?? ''),
            'activeCount' => $activeCount,
            'usedMonths' => $used,
        ]);
    }

    public function store(Request $request, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'title' => ['nullable', 'string', 'max:150'],
        ], [
            'month.required' => 'Pick the payroll month.',
            'month.regex' => 'Pick a valid payroll month.',
        ]);

        try {
            $payroll = $service->createDraft($data['month'], $data['title'] ?? null, auth('admin')->id());
        } catch (HrException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.payroll.created', auth('admin')->id(), [
            'payroll_id' => $payroll->id, 'month' => $payroll->month, 'items' => $payroll->items->count(),
        ]);

        return redirect()->route('admin.hr.payrolls.show', $payroll)
            ->with('success', 'Draft payroll created for '.Payroll::monthLabel($payroll->month).' — '.$payroll->items->count().' payslip lines from attendance.');
    }

    public function show(Payroll $payroll, PayrollService $service): View
    {
        $payroll->load([
            'creator:id,name',
            'items' => fn ($q) => $q->with(['employee.department:id,name', 'employee.designation:id,name'])->orderBy('id'),
        ]);

        return view('admin.hr.payrolls.show', [
            'payroll' => $payroll,
            'totals' => $service->totals($payroll),
            'voucher' => $payroll->voucher(),
            'paymentMethods' => config('hr.payment_methods'),
            'monthLabel' => Payroll::monthLabel($payroll->month),
        ]);
    }

    public function save(Request $request, Payroll $payroll, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'rows' => ['nullable', 'array'],
            'rows.*.bonus' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'rows.*.overtime' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'rows.*.adjustment' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'rows.*.note' => ['nullable', 'string', 'max:250'],
        ]);

        try {
            $service->saveDraft($payroll, $data['rows'] ?? []);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.payroll.saved', auth('admin')->id(), ['payroll_id' => $payroll->id, 'month' => $payroll->month]);

        return redirect()->route('admin.hr.payrolls.show', $payroll)
            ->with('success', 'Draft worksheet saved — totals recalculated.');
    }

    public function recalculate(Payroll $payroll, PayrollService $service): RedirectResponse
    {
        try {
            $service->recalculateDraft($payroll);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.hr.payrolls.show', $payroll)
            ->with('success', 'Attendance and salary components re-pulled — bonus, overtime & adjustment kept.');
    }

    public function finalize(Payroll $payroll, PayrollService $service): RedirectResponse
    {
        try {
            $service->finalize($payroll, auth('admin')->id());
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        $totals = $service->totals($payroll->refresh());

        ActivityLog::log('hr.payroll.finalized', auth('admin')->id(), [
            'payroll_id' => $payroll->id, 'month' => $payroll->month, 'net' => $totals['net'],
        ]);

        return redirect()->route('admin.hr.payrolls.show', $payroll)
            ->with('success', 'Payroll finalized for '.Payroll::monthLabel($payroll->month).' — '.Money::format($totals['net']).' payable to '.$totals['count'].' '.($totals['count'] === 1 ? 'employee' : 'employees').'. Worksheet is now locked.');
    }

    public function paid(Request $request, Payroll $payroll, PayrollService $service): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['nullable', 'integer'],
            'method' => ['required', Rule::in(array_keys((array) config('hr.payment_methods', [])))],
            'post_voucher' => ['nullable', 'boolean'],
        ], [
            'method.required' => 'Pick a payment method (cash, bank or bKash).',
            'method.in' => 'Pick a payment method (cash, bank or bKash).',
        ]);

        $itemId = ! empty($data['item_id']) ? (int) $data['item_id'] : null;
        $postVoucher = $request->boolean('post_voucher');

        try {
            $payroll = $service->markPaid($payroll, $itemId, $data['method'], $postVoucher);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        $methodLabel = (string) config('hr.payment_methods.'.$data['method'], $data['method']);
        $paidNow = PayrollItem::query()->where('payroll_id', $payroll->id)->whereNotNull('paid_at')->count();
        $all = PayrollItem::query()->where('payroll_id', $payroll->id)->count();

        ActivityLog::log('hr.payroll.paid', auth('admin')->id(), [
            'payroll_id' => $payroll->id, 'item_id' => $itemId, 'method' => $data['method'], 'paid' => $paidNow.'/'.$all,
        ]);

        $msg = ($itemId !== null ? 'Payslip marked paid' : 'Unpaid payslips marked paid').' ('.$methodLabel.') — '.$paidNow.' of '.$all.' paid.';

        if ($postVoucher && $payroll->isPaid()) {
            $voucher = $payroll->voucher();
            if ($voucher) {
                $msg .= ' Salary voucher '.$voucher->voucher_no.' posted.';
                ActivityLog::log('hr.payroll.voucher_posted', auth('admin')->id(), [
                    'payroll_id' => $payroll->id, 'voucher_no' => $voucher->voucher_no, 'total' => (float) $voucher->total_amount,
                ]);
            } else {
                return redirect()->route('admin.hr.payrolls.show', $payroll)
                    ->with('success', $msg)
                    ->with('error', 'The salary voucher was not posted — check Settings → Accounts (auto-post on, Salary Expense mapped). You can retry with “Post Salary Voucher”.');
            }
        }

        return redirect()->route('admin.hr.payrolls.show', $payroll)->with('success', $msg);
    }

    public function voucher(Payroll $payroll, PayrollService $service): RedirectResponse
    {
        try {
            $voucher = $service->postVoucher($payroll);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.payroll.voucher_posted', auth('admin')->id(), [
            'payroll_id' => $payroll->id, 'voucher_no' => $voucher->voucher_no, 'total' => (float) $voucher->total_amount,
        ]);

        return redirect()->route('admin.hr.payrolls.show', $payroll)
            ->with('success', 'Salary voucher '.$voucher->voucher_no.' posted — '.Money::format((float) $voucher->total_amount).' debited to Salary Expense.');
    }

    public function destroy(Payroll $payroll, PayrollService $service): RedirectResponse
    {
        try {
            $service->deleteDraft($payroll);
        } catch (HrException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLog::log('hr.payroll.deleted', auth('admin')->id(), ['payroll_id' => $payroll->id, 'month' => $payroll->month]);

        return redirect()->route('admin.hr.payrolls')
            ->with('success', 'Draft payroll for '.Payroll::monthLabel($payroll->month).' deleted.');
    }

    public function payslip(PayrollItem $payrollItem): View
    {
        $payrollItem->load(['payroll', 'employee.department:id,name', 'employee.designation:id,name']);

        return view('admin.hr.payslip', [
            'item' => $payrollItem,
            'employee' => $payrollItem->employee,
            'payroll' => $payrollItem->payroll,
            'monthLabel' => Payroll::monthLabel((string) $payrollItem->payroll?->month),
        ]);
    }
}
