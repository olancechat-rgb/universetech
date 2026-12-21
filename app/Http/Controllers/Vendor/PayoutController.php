<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorPayout;
use App\Models\VendorWalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    private const MIN_PAYOUT = 1000.0;

    public function index(): View
    {
        $vendor = auth('vendor')->user()->vendor;

        $transactions = $vendor->walletTransactions()->with('order')->paginate(12);
        $payouts = $vendor->payouts()->latest()->paginate(10);

        $gross = (float) $vendor->walletTransactions()->where('type', 'sale')->sum('amount');
        $paidOut = (float) $vendor->payouts()->whereIn('status', [VendorPayout::STATUS_APPROVED, VendorPayout::STATUS_PAID])->sum('amount');
        $pendingPayout = (float) $vendor->payouts()->where('status', VendorPayout::STATUS_REQUESTED)->sum('amount');
        $balance = (float) $vendor->walletTransactions()->sum('amount') - $pendingPayout - $paidOut;

        return view('vendor.payouts', [
            'balance' => $balance,
            'gross' => $gross,
            'paidOut' => $paidOut,
            'pendingPayout' => $pendingPayout,
            'minPayout' => self::MIN_PAYOUT,
            'transactions' => $transactions,
            'payouts' => $payouts,
        ]);
    }

    public function request(Request $request): RedirectResponse
    {
        $vendor = auth('vendor')->user()->vendor;

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:'.self::MIN_PAYOUT],
            'method' => ['required', 'in:bank,mobile'],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'amount.min' => 'Minimum payout request is '.\App\Support\Money::format(self::MIN_PAYOUT).'.',
        ]);

        $pendingPayout = (float) $vendor->payouts()->where('status', VendorPayout::STATUS_REQUESTED)->sum('amount');
        $paidOut = (float) $vendor->payouts()->whereIn('status', [VendorPayout::STATUS_APPROVED, VendorPayout::STATUS_PAID])->sum('amount');
        $balance = (float) $vendor->walletTransactions()->sum('amount') - $pendingPayout - $paidOut;

        if ((float) $validated['amount'] > $balance) {
            return back()->withInput()->with('error', 'Requested amount exceeds your available balance ('.\App\Support\Money::format($balance).').');
        }

        if ($validated['method'] === 'bank' && ! $vendor->bank_account_number) {
            return back()->withInput()->with('error', 'Add your bank account details in Store Settings first.');
        }
        if ($validated['method'] === 'mobile' && ! $vendor->mobile_wallet_number) {
            return back()->withInput()->with('error', 'Add your bKash / mobile wallet number in Store Settings first.');
        }

        VendorPayout::query()->create([
            'vendor_id' => $vendor->id,
            'amount' => (float) $validated['amount'],
            'method' => $validated['method'],
            'status' => VendorPayout::STATUS_REQUESTED,
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()->route('vendor.payouts')->with('success', 'Payout request of '.\App\Support\Money::format((float) $validated['amount']).' submitted — our finance team processes requests within 2 working days.');
    }
}
