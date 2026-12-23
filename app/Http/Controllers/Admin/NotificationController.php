<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Phase 20 — admin notification centre (header bell). Every admin sees only their own
 * database notifications (stock request updates land here).
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth('admin')->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $filter === 'unread' ? $user->unreadNotifications() : $user->notifications();
        $items = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return view('admin.notifications.index', [
            'items' => $items,
            'filter' => $filter,
            'unreadCount' => $user->unreadNotifications()->count(),
            'totalCount' => $user->notifications()->count(),
        ]);
    }

    /** Open one of my notifications: mark it read, then jump to the page it is about. */
    public function open(string $id): RedirectResponse
    {
        $user = auth('admin')->user();
        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $url = (string) data_get($notification->data, 'url', '');
        if ($url !== '' && str_starts_with($url, url('/'))) {
            return redirect()->to($url);
        }

        return redirect()->route('admin.notifications.index');
    }

    public function read(string $id): RedirectResponse
    {
        $user = auth('admin')->user();
        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function readAll(): RedirectResponse
    {
        $user = auth('admin')->user();
        $count = $user->unreadNotifications()->count();

        if ($count > 0) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return back()->with('success', $count > 0
            ? $count.' notification'.($count === 1 ? '' : 's').' marked as read.'
            : 'No unread notifications.');
    }
}
