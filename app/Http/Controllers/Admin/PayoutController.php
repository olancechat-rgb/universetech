<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\VendorPayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = VendorPayout::query()->with('vendor.user');
        if (in_array($status, ['requested', 'approved', 'paid', 'rejected'])) {
            $query->where('status', $status);
        }
        if (! $status) {
            $query->orderByRaw("FIELD(status, 'requested', 'approved', 'paid', 'rejected')");
        } else {
            $query->latest();
        }

        $counts = VendorPayout::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.payouts', [
            'payouts' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'pendingTotal' => (float) VendorPayout::query()->where('status', 'requested')->sum('amount'),
        ]);
    }

    /** Mark a request paid — records who processed it and when. */
    public function pay(Request $request, VendorPayout $payout): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:60'],
        ], ['reference.required' => 'Enter the bank / wallet transaction reference.']);

        if ($payout->status !== VendorPayout::STATUS_REQUESTED) {
            return back()->with('error', 'This payout is already processed.');
        }

        $payout->update([
            'status' => VendorPayout::STATUS_PAID,
            'reference' => $validated['reference'],
            'processed_by' => auth('admin')->id(),
            'processed_at' => now(),
            'note' => 'Paid via '.($payout->method === 'bank' ? 'bank transfer' : 'mobile wallet').'.',
        ]);

        // Accounts (Phase 14) — Dr Vendor Payable, Cr Bank.
        app(\App\Services\Accounts\LedgerService::class)->auto('payout', ['payout' => $payout->refresh()]);

        ActivityLog::log('payout.paid', auth('admin')->id(), [
            'payout_id' => $payout->id,
            'vendor_id' => $payout->vendor_id,
            'amount' => (float) $payout->amount,
            'method' => $payout->method,
            'reference' => $validated['reference'],
        ], $request->ip());

        return back()->with('success', 'Payout of '.\App\Support\Money::format((float) $payout->amount).' to '.$payout->vendor->shop_name.' marked paid.');
    }

    public function reject(Request $request, VendorPayout $payout): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:300'],
        ], ['note.required' => 'Tell the vendor why this payout is rejected.']);

        if ($payout->status !== VendorPayout::STATUS_REQUESTED) {
            return back()->with('error', 'This payout is already processed.');
        }

        $payout->update([
            'status' => VendorPayout::STATUS_REJECTED,
            'note' => $validated['note'],
            'processed_by' => auth('admin')->id(),
            'processed_at' => now(),
        ]);

        ActivityLog::log('payout.rejected', auth('admin')->id(), [
            'payout_id' => $payout->id,
            'vendor_id' => $payout->vendor_id,
            'amount' => (float) $payout->amount,
            'note' => $validated['note'],
        ], $request->ip());

        return back()->with('success', 'Payout rejected — the vendor sees your reason and the amount returns to their balance.');
    }
}
