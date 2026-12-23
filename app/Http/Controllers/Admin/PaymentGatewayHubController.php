<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Support\Clock;
use Illuminate\View\View;

/**
 * Phase 22D — Payment Gateway Management hub: one screen to see which gateways are live,
 * the manual payment proofs (screenshots / TrxID) awaiting verification and the latest
 * gateway activity. The existing checkout integration (PaymentGateway drivers, PaymentService,
 * TransactionController approve/reject) is untouched — this page only reads and links to it.
 */
class PaymentGatewayHubController extends Controller
{
    public function index(): View
    {
        $gateways = PaymentGateway::query()->orderBy('sort_order')->orderBy('id')->get();

        $todayStart = Clock::today()->utc();
        $todayEnd = Clock::now()->endOfDay()->utc();

        $stats = [
            'enabled' => $gateways->where('is_enabled', true)->count(),
            'total_gateways' => $gateways->count(),
            'awaiting_count' => Payment::query()->where('status', Payment::STATUS_AWAITING)->count(),
            'awaiting_sum' => (float) Payment::query()->where('status', Payment::STATUS_AWAITING)->sum('amount'),
            'paid_today_count' => Payment::query()->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$todayStart, $todayEnd])->count(),
            'paid_today_sum' => (float) Payment::query()->where('status', Payment::STATUS_PAID)->whereBetween('paid_at', [$todayStart, $todayEnd])->sum('amount'),
            'paid_total_sum' => (float) Payment::query()->where('status', Payment::STATUS_PAID)->sum('amount'),
            'failed_count' => Payment::query()->whereIn('status', [Payment::STATUS_FAILED, Payment::STATUS_CANCELLED])->count(),
            'refunded_count' => Payment::query()->where('status', Payment::STATUS_REFUNDED)->count(),
            'refunded_sum' => (float) Payment::query()->where('status', Payment::STATUS_REFUNDED)->sum('amount'),
        ];

        // per-gateway numbers for the cards
        $perGateway = Payment::query()
            ->selectRaw('gateway_code, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as paid_count, SUM(CASE WHEN status = ? THEN amount ELSE 0 END) as paid_sum, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as awaiting_count', [Payment::STATUS_PAID, Payment::STATUS_PAID, Payment::STATUS_AWAITING])
            ->whereNotNull('gateway_code')
            ->groupBy('gateway_code')
            ->get()
            ->keyBy('gateway_code');

        // payments whose gateway code is not in the dictionary (legacy method strings) are still counted
        $knownCodes = $gateways->pluck('code')->all();
        $unknownCodes = $perGateway->keys()->filter(fn ($code) => ! in_array($code, $knownCodes, true))->values();

        $awaiting = Payment::query()
            ->with('order')
            ->where('status', Payment::STATUS_AWAITING)
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(8)
            ->get();

        $recent = Payment::query()
            ->with('order')
            ->whereIn('status', [Payment::STATUS_FAILED, Payment::STATUS_CANCELLED, Payment::STATUS_REFUNDED, Payment::STATUS_AWAITING])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.payment-gateway-hub', [
            'gateways' => $gateways,
            'stats' => $stats,
            'perGateway' => $perGateway,
            'unknownCodes' => $unknownCodes,
            'awaiting' => $awaiting,
            'recent' => $recent,
        ]);
    }
}
