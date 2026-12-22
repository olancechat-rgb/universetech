<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentService;
use App\Support\Clock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin → Transactions (Phase 11B): every payment attempt / manual submission with
 * approve (mark as paid) / reject actions and the private screenshot preview.
 */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = is_string($status) && in_array($status, Payment::STATUSES, true) ? $status : null;
        $gateway = trim((string) $request->query('gateway'));
        $q = trim((string) $request->query('q'));
        $from = Clock::parseLocalDate($request->query('from'));
        $to = Clock::parseLocalDate($request->query('to'));

        $query = Payment::query()->with(['order'])->latest('id');

        if ($status) {
            $query->where('status', $status);
        }
        if ($gateway !== '') {
            $query->where('gateway_code', $gateway);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('transaction_id', 'like', '%'.$q.'%')
                    ->orWhere('sender_number', 'like', '%'.$q.'%')
                    ->orWhere('reference', 'like', '%'.$q.'%')
                    ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', '%'.$q.'%')
                        ->orWhere('customer_name', 'like', '%'.$q.'%')
                        ->orWhere('customer_phone', 'like', '%'.$q.'%'));
            });
        }
        if ($from) {
            $query->where('created_at', '>=', $from->copy()->startOfDay()->utc());
        }
        if ($to) {
            $query->where('created_at', '<=', $to->copy()->endOfDay()->utc());
        }

        $todayStart = Clock::today()->utc();
        $todayEnd = Clock::now()->endOfDay()->utc();

        $stats = [
            'awaiting' => Payment::query()->where('status', Payment::STATUS_AWAITING)->count(),
            'paid_today_count' => Payment::query()->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$todayStart, $todayEnd])->count(),
            'paid_today_sum' => (float) Payment::query()->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$todayStart, $todayEnd])->sum('amount'),
            'refunded_count' => Payment::query()->where('status', Payment::STATUS_REFUNDED)->count(),
            'refunded_sum' => (float) Payment::query()->where('status', Payment::STATUS_REFUNDED)->sum('amount'),
        ];

        $statusCounts = Payment::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $gateways = collect(PaymentGateway::allCached())->pluck('code')
            ->merge(Payment::query()->whereNotNull('gateway_code')->distinct()->pluck('gateway_code'))
            ->filter()->unique()->values();

        return view('admin.transactions', [
            'payments' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'gateway' => $gateway,
            'search' => $q,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'gateways' => $gateways,
            'statuses' => Payment::STATUSES,
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['order', 'verifier']);

        return view('admin.transaction-details', [
            'payment' => $payment,
            'order' => $payment->order,
            'gatewayRow' => PaymentGateway::query()->where('code', $payment->gateway_code)->first(),
        ]);
    }

    public function approve(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:250'],
        ]);

        if ($payment->status === Payment::STATUS_PAID) {
            return back()->with('status', 'Payment #'.$payment->id.' is already paid.');
        }
        if (in_array($payment->status, [Payment::STATUS_REFUNDED, Payment::STATUS_CANCELLED], true)) {
            return back()->with('error', 'A '.$payment->status.' payment cannot be marked as paid — ask the customer to submit a new payment.');
        }

        $done = $payments->approveManual($payment, $validated['note'] ?? null, auth('admin')->id());
        $orderNo = $payment->order?->order_no ?? '—';

        if ($done) {
            ActivityLog::log('payments.manual_approved', auth('admin')->id(), [
                'payment_id' => $payment->id,
                'order_no' => $orderNo,
                'amount' => (float) $payment->amount,
                'method' => $payment->method,
                'note' => $validated['note'] ?? null,
            ], $request->ip());
        }

        return back()->with($done ? 'success' : 'status', $done
            ? 'Payment #'.$payment->id.' marked as paid — order '.$orderNo.' is now paid.'
            : 'Payment #'.$payment->id.' was already paid.');
    }

    public function reject(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:250'],
        ], [
            'note.required' => 'Tell the customer why the payment was rejected (shown as the payment note).',
        ]);

        if ($payment->status === Payment::STATUS_PAID) {
            return back()->with('error', 'Paid payments cannot be rejected — refund the order instead.');
        }
        if (in_array($payment->status, [Payment::STATUS_REFUNDED, Payment::STATUS_CANCELLED], true)) {
            return back()->with('error', 'This payment is already '.$payment->status.'.');
        }

        $payments->rejectManual($payment, $validated['note'], auth('admin')->id());

        ActivityLog::log('payments.manual_rejected', auth('admin')->id(), [
            'payment_id' => $payment->id,
            'order_no' => $payment->order?->order_no,
            'amount' => (float) $payment->amount,
            'note' => $validated['note'],
        ], $request->ip());

        return back()->with('success', 'Payment #'.$payment->id.' rejected — the customer can submit the payment again from the payment page.');
    }

    /** Stream the uploaded payment screenshot from the private disk. */
    public function screenshot(Payment $payment): StreamedResponse
    {
        $path = (string) $payment->screenshot_path;
        if ($path === '' || ! str_starts_with($path, 'payment-screenshots/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }
}
