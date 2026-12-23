<?php

namespace App\Http\Controllers\Admin\Messaging;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SmsGateway;
use App\Models\SmsLog;
use App\Services\Messaging\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Phase 22C — SMS gateways (Bangladesh providers): credentials, active/default switch
 * and "send test SMS". Every test/send is written to sms_logs (SMS Logs page).
 */
class SmsGatewayController extends Controller
{
    /** Credential form fields per driver — secret values are never echoed back. */
    public const DRIVER_FIELDS = [
        'mimsms' => [
            ['key' => 'user_name', 'label' => 'User name', 'type' => 'text', 'hint' => 'The username of your MiM SMS account.'],
            ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'hint' => 'From MiM SMS → API settings.'],
            ['key' => 'sender_name', 'label' => 'Sender name (mask)', 'type' => 'text', 'hint' => 'Approved sender mask, e.g. 8809613xxxxxx.'],
            ['key' => 'transaction_type', 'label' => 'Transaction type', 'type' => 'select', 'default' => 'T', 'options' => ['T' => 'T — Transactional (non-marketing)', 'P' => 'P — Promotional'], 'hint' => 'Use Transactional (T) for OTP and order messages.'],
        ],
        'bulksmsbd24' => [
            ['key' => 'endpoint_url', 'label' => 'API endpoint URL', 'type' => 'text', 'hint' => 'The endpoint given in your Bulk SMS BD 24 API docs, e.g. http://bulksmsbd24.com/api.php (ask their support if unsure).'],
            ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'hint' => 'From the Bulk SMS BD 24 dashboard.'],
            ['key' => 'sender_id', 'label' => 'Sender ID', 'type' => 'text', 'hint' => 'Approved sender ID / mask.'],
        ],
        'bulksmsbd' => [
            ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'hint' => 'From bulksmsbd.net → API.'],
            ['key' => 'sender_id', 'label' => 'Sender ID', 'type' => 'text', 'hint' => 'Approved sender ID, e.g. 8809613xxxxxx.'],
        ],
        'alphasms' => [
            ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'hint' => 'From api.sms.net.bd → API key.'],
            ['key' => 'sender_id', 'label' => 'Sender ID (optional)', 'type' => 'text', 'hint' => 'Leave blank to use the default mask of your account.'],
        ],
        'elitbuzz' => [
            ['key' => 'endpoint_url', 'label' => 'API endpoint URL', 'type' => 'text', 'default' => 'http://cp.elitbuzz-bd.com/smsapi', 'hint' => 'Default: http://cp.elitbuzz-bd.com/smsapi (some accounts use https://).'],
            ['key' => 'api_key', 'label' => 'API key', 'type' => 'secret', 'hint' => 'From the Elitbuzz dashboard.'],
            ['key' => 'sender_id', 'label' => 'Sender ID', 'type' => 'text', 'hint' => 'Approved sender ID / mask.'],
        ],
        'greenweb' => [
            ['key' => 'endpoint_url', 'label' => 'API endpoint URL', 'type' => 'text', 'default' => 'http://api.greenweb.com.bd/api.php', 'hint' => 'Default: http://api.greenweb.com.bd/api.php'],
            ['key' => 'token', 'label' => 'Token', 'type' => 'secret', 'hint' => 'The API token from your GreenWeb account.'],
        ],
    ];

    public function index(): View
    {
        $gateways = SmsGateway::query()->orderBy('sort_order')->orderBy('id')->get();

        $stats = [
            'active' => $gateways->where('is_active', true)->count(),
            'sent' => SmsLog::query()->where('status', 'sent')->count(),
            'failed' => SmsLog::query()->where('status', 'failed')->count(),
            'today' => SmsLog::query()->whereDate('created_at', now()->toDateString())->count(),
        ];

        return view('admin.messaging.sms-gateways', [
            'gateways' => $gateways,
            'fields' => self::DRIVER_FIELDS,
            'stats' => $stats,
            'recentLogs' => SmsLog::query()->latest('id')->limit(8)->get(),
        ]);
    }

    public function update(Request $request, SmsGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
            'credentials' => ['nullable', 'array'],
        ]);

        $fields = self::DRIVER_FIELDS[$gateway->driver] ?? [];
        $posted = (array) ($request->input('credentials') ?? []);
        $credentials = $gateway->creds();

        foreach ($fields as $field) {
            $key = $field['key'];
            if (! array_key_exists($key, $posted)) {
                continue;
            }
            $value = trim((string) $posted[$key]);

            if (($field['type'] ?? 'text') === 'secret') {
                if ($value === '') {
                    continue; // blank secret = keep the saved value
                }
                $credentials[$key] = $value;
            } elseif ($value === '') {
                if (in_array($key, ['endpoint_url'], true) && isset($field['default'])) {
                    unset($credentials[$key]); // fall back to the built-in default endpoint
                } elseif ($field['type'] === 'select' && isset($field['default'])) {
                    $credentials[$key] = (string) $field['default'];
                } else {
                    unset($credentials[$key]);
                }
            } else {
                $credentials[$key] = $value;
            }
        }

        $gateway->credentials = $credentials;
        if (isset($data['name']) && trim($data['name']) !== '') {
            $gateway->name = trim($data['name']);
        }
        if (array_key_exists('description', $data)) {
            $gateway->description = $data['description'];
        }
        if (isset($data['sort_order'])) {
            $gateway->sort_order = (int) $data['sort_order'];
        }
        if ($request->has('is_active')) {
            $gateway->is_active = $request->boolean('is_active');
        }
        $gateway->save();

        if ($request->boolean('is_default')) {
            return $this->setDefault($gateway, $request, false);
        }

        ActivityLog::log('messaging.sms.gateway.updated', auth('admin')->id(), [
            'gateway' => $gateway->code,
            'is_active' => $gateway->is_active,
        ], $request->ip());

        return redirect()->route('admin.messaging.sms.index')->with('success', $gateway->name.' saved.');
    }

    public function toggle(SmsGateway $gateway): RedirectResponse
    {
        $gateway->is_active = ! $gateway->is_active;
        if (! $gateway->is_active) {
            $gateway->is_default = false;
        }
        $gateway->save();

        ActivityLog::log('messaging.sms.gateway.toggled', auth('admin')->id(), [
            'gateway' => $gateway->code,
            'is_active' => $gateway->is_active,
        ], request()->ip());

        return back()->with('success', $gateway->name.' is now '.($gateway->is_active ? 'active — automatic SMS can use it.' : 'inactive.'));
    }

    public function makeDefault(Request $request, SmsGateway $gateway): RedirectResponse
    {
        if (! $gateway->hasCredential()) {
            return back()->with('error', 'Save the API credentials for '.$gateway->name.' before making it the default gateway.');
        }

        return $this->setDefault($gateway, $request, true);
    }

    private function setDefault(SmsGateway $gateway, Request $request, bool $flash = true): RedirectResponse
    {
        SmsGateway::query()->where('id', '!=', $gateway->id)->update(['is_default' => false]);
        $gateway->forceFill(['is_default' => true, 'is_active' => true])->save();

        ActivityLog::log('messaging.sms.gateway.default', auth('admin')->id(), ['gateway' => $gateway->code], $request->ip());

        return redirect()->route('admin.messaging.sms.index')
            ->with('success', $gateway->name.' is now the default SMS gateway — all OTP, order and payment SMS go through it.');
    }

    /** "Send test SMS" — goes through the selected gateway even if it is not the default. */
    public function test(Request $request, SmsGateway $gateway, SmsService $sms): RedirectResponse
    {
        $data = $request->validate([
            'to' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:320'],
        ], [
            'to.required' => 'Enter the mobile number that should receive the test SMS.',
            'message.required' => 'Write the test message text.',
        ]);

        $result = $sms->test($gateway, $data['to'], $data['message']);

        ActivityLog::log('messaging.sms.tested', auth('admin')->id(), [
            'gateway' => $gateway->code,
            'ok' => $result['ok'],
            'to' => $data['to'],
        ], $request->ip());

        return redirect()->to(route('admin.messaging.sms.index').'#gw-'.$gateway->id)
            ->with($result['ok'] ? 'success' : 'error', Str::limit($result['message'], 400, ''));
    }
}
