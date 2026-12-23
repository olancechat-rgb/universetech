<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\SmsGateway;
use App\Models\SmsLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Phase 22C — SMS log: every message sent or attempted, with the gateway's raw response. */
class SmsLogController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $status = in_array($status, ['sent', 'failed'], true) ? $status : '';
        $gateway = trim((string) $request->query('gateway', ''));
        $template = trim((string) $request->query('template', ''));
        $q = trim((string) $request->query('q', ''));

        $query = SmsLog::query()->latest('id');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($gateway !== '') {
            $query->where('gateway_code', $gateway);
        }
        if ($template !== '') {
            $query->where('template_key', $template);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('to_phone', 'like', '%'.$q.'%')
                    ->orWhere('message', 'like', '%'.$q.'%')
                    ->orWhere('gateway_name', 'like', '%'.$q.'%');
            });
        }

        $base = SmsLog::query();

        return view('admin.messaging.sms-logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'status' => $status,
            'gateway' => $gateway,
            'template' => $template,
            'q' => $q,
            'gateways' => SmsGateway::query()->orderBy('sort_order')->get(),
            'templates' => SmsLog::query()->whereNotNull('template_key')->distinct()->orderBy('template_key')->pluck('template_key'),
            'stats' => [
                'total' => (clone $base)->count(),
                'sent' => (clone $base)->where('status', 'sent')->count(),
                'failed' => (clone $base)->where('status', 'failed')->count(),
                'today' => (clone $base)->whereDate('created_at', now()->toDateString())->count(),
            ],
        ]);
    }
}
