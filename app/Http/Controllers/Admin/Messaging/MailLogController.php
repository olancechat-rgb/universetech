<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\MailLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phase 22C — Mail log: every outgoing email (sent via SMTP, log mailer, or failed). */
class MailLogController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = in_array($status, ['sent', 'failed'], true) ? $status : '';
        $template = trim((string) $request->query('template', ''));
        $q = trim((string) $request->query('q', ''));

        $query = MailLog::query()->latest('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($template !== '') {
            $query->where('template_key', $template);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('to_email', 'like', '%'.$q.'%')
                    ->orWhere('to_name', 'like', '%'.$q.'%')
                    ->orWhere('subject', 'like', '%'.$q.'%');
            });
        }

        $base = MailLog::query();

        return view('admin.messaging.mail-logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'status' => $status,
            'template' => $template,
            'q' => $q,
            'templates' => MailLog::query()->whereNotNull('template_key')->distinct()->orderBy('template_key')->pluck('template_key'),
            'stats' => [
                'total' => (clone $base)->count(),
                'sent' => (clone $base)->where('status', 'sent')->count(),
                'failed' => (clone $base)->where('status', 'failed')->count(),
                'today' => (clone $base)->whereDate('created_at', now()->toDateString())->count(),
            ],
        ]);
    }
}
