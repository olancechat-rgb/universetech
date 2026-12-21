<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'new');

        return view('admin.inbox', [
            'messages' => ContactMessage::query()
                ->when($status !== 'all', fn ($q) => $q->where('is_read', $status !== 'new' ? true : false))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'newCount' => ContactMessage::query()->where('is_read', false)->count(),
            'openTickets' => ServiceRequest::query()->whereIn('status', [ServiceRequest::STATUS_NEW, ServiceRequest::STATUS_IN_PROGRESS])->count(),
        ]);
    }

    public function read(ContactMessage $message): RedirectResponse
    {
        $message->update(['is_read' => true]);

        return back()->with('success', 'Marked as read.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }

    public function tickets(Request $request): View
    {
        $status = $request->query('status');

        return view('admin.tickets', [
            'tickets' => ServiceRequest::query()
                ->with(['vendor', 'user'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'counts' => ServiceRequest::query()->toBase()
                ->selectRaw("status, count(*) as n")->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function advance(Request $request, ServiceRequest $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,in_progress,done,cancelled'],
        ]);

        $ticket->update(['status' => $validated['status']]);

        return back()->with('success', $ticket->ticket_no.' → '.$validated['status']);
    }
}
