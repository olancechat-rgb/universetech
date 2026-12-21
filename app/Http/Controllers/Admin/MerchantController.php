<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Vendor;
use App\Models\VendorDocument;
use App\Models\VendorWalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class MerchantController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = Vendor::query()->with('user')->withCount('orders')->latest();
        if (in_array($status, ['pending', 'under_review', 'approved', 'rejected', 'suspended'])) {
            $query->where('status', $status);
        }

        return view('admin.merchants', [
            'vendors' => $query->paginate(15)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Vendor $merchant): View
    {
        return view('admin.merchant-details', [
            'vendor' => $merchant->load('user'),
            'documents' => $merchant->documents()->latest()->get(),
            'orders' => $merchant->orders()->latest('placed_at')->limit(10)->get(),
            'wallet' => $merchant->walletTransactions()->latest()->limit(10)->get(),
            'stockRows' => $merchant->stocks()->where('is_active', true)->count(),
            'walletBalance' => (float) VendorWalletTransaction::query()->where('vendor_id', $merchant->id)->sum('amount'),
        ]);
    }

    /** Stream a verification document from the private disk. */
    public function document(Vendor $merchant, VendorDocument $document): StreamedResponse
    {
        abort_unless((int) $document->vendor_id === (int) $merchant->id, 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    public function approve(Vendor $merchant): RedirectResponse
    {
        if ($merchant->status === Vendor::STATUS_APPROVED) {
            return back()->with('error', 'Vendor is already approved.');
        }

        $merchant->forceFill([
            'status' => Vendor::STATUS_APPROVED,
            'approved_at' => now(),
            'rejection_reason' => null,
        ])->save();
        $merchant->documents()->update(['status' => 'verified']);

        return back()->with('success', $merchant->shop_name.' approved — the hub can now stock products and fulfill orders.');
    }

    public function reject(Request $request, Vendor $merchant): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($merchant->status === Vendor::STATUS_APPROVED) {
            return back()->with('error', 'Suspend an approved vendor instead of rejecting.');
        }

        $merchant->forceFill([
            'status' => Vendor::STATUS_REJECTED,
            'rejection_reason' => $validated['reason'],
            'rejected_at' => now(),
        ])->save();
        $merchant->documents()->update(['status' => 'rejected']);

        return back()->with('success', $merchant->shop_name.' rejected — the owner sees your reason and can resubmit.');
    }

    public function toggleSuspend(Vendor $merchant): RedirectResponse
    {
        if ($merchant->status === Vendor::STATUS_SUSPENDED) {
            $merchant->update(['status' => Vendor::STATUS_APPROVED]);
            $msg = $merchant->shop_name.' re-activated.';
        } elseif ($merchant->status === Vendor::STATUS_APPROVED) {
            $merchant->update(['status' => Vendor::STATUS_SUSPENDED]);
            $msg = $merchant->shop_name.' suspended — orders stop flowing to this hub.';
        } else {
            return back()->with('error', 'Only approved or suspended vendors can be toggled.');
        }

        return back()->with('success', $msg);
    }
}
