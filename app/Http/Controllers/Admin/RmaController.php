<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RmaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RmaController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $query = RmaRequest::query()->with(['user', 'order', 'product', 'orderItem']);
        if (in_array($status, ['requested', 'approved', 'rejected', 'completed'])) {
            $query->where('status', $status);
        }

        $counts = RmaRequest::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.rmas', [
            'rmas' => $query->latest()->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function approve(Request $request, RmaRequest $rma): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        if ($rma->status !== RmaRequest::STATUS_REQUESTED) {
            return back()->with('error', 'Only requested RMAs can be approved.');
        }

        $rma->update([
            'status' => RmaRequest::STATUS_APPROVED,
            'resolution_note' => $validated['note'] ?? 'Pickup scheduled — our courier collects the item.',
        ]);

        return back()->with('success', $rma->rma_no.' approved — free pickup scheduled.');
    }

    public function reject(Request $request, RmaRequest $rma): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:300'],
        ], ['note.required' => 'Tell the customer why the request is rejected.']);

        if (! in_array($rma->status, [RmaRequest::STATUS_REQUESTED, RmaRequest::STATUS_APPROVED], true)) {
            return back()->with('error', 'This RMA is already closed.');
        }

        $rma->update([
            'status' => RmaRequest::STATUS_REJECTED,
            'resolution_note' => $validated['note'],
        ]);

        return back()->with('success', $rma->rma_no.' rejected — the customer sees your reason.');
    }

    public function complete(Request $request, RmaRequest $rma): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        if ($rma->status !== RmaRequest::STATUS_APPROVED) {
            return back()->with('error', 'Approve the RMA before completing it.');
        }

        \DB::transaction(function () use ($rma, $validated): void {
            $rma->update([
                'status' => RmaRequest::STATUS_COMPLETED,
                'resolution_note' => $validated['note'] ?? match ($rma->type) {
                    'replacement' => 'Replacement unit delivered.',
                    'warranty' => 'Repaired under warranty and returned.',
                    default => 'Refund issued to the original payment method.',
                },
            ]);

            if ($rma->type === 'return' && $rma->order) {
                $rma->order->update(['status' => \App\Models\Order::STATUS_RETURNED]);
            }
        });

        return back()->with('success', $rma->rma_no.' completed — customer notified.');
    }
}
