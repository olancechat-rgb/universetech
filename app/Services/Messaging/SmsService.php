<?php

namespace App\Services\Messaging;

use App\Models\SmsGateway;
use App\Models\SmsLog;
use App\Models\SmsTemplate;
use App\Services\Messaging\Sms\AlphaSmsDriver;
use App\Services\Messaging\Sms\BulkSmsBd24Driver;
use App\Services\Messaging\Sms\BulkSmsBdDriver;
use App\Services\Messaging\Sms\ElitbuzzDriver;
use App\Services\Messaging\Sms\GreenWebDriver;
use App\Services\Messaging\Sms\MimSmsDriver;
use App\Services\Messaging\Sms\SmsDriver;
use Illuminate\Support\Str;

/**
 * Phase 22C — SMS centre: picks the active/default gateway, normalizes BD numbers,
 * renders templates, writes every attempt to sms_logs and returns a uniform result:
 *   ['ok' => bool, 'message' => string, 'log' => ?SmsLog, 'http_status' => ?int, 'response' => ?string]
 */
class SmsService
{
    public function driver(?string $driver): ?SmsDriver
    {
        return match ($driver) {
            'mimsms' => new MimSmsDriver(),
            'bulksmsbd24' => new BulkSmsBd24Driver(),
            'bulksmsbd' => new BulkSmsBdDriver(),
            'alphasms' => new AlphaSmsDriver(),
            'elitbuzz' => new ElitbuzzDriver(),
            'greenweb' => new GreenWebDriver(),
            default => null,
        };
    }

    /** The gateway that automatic messages use: active + default first, then any active one. */
    public function activeGateway(): ?SmsGateway
    {
        return SmsGateway::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();
    }

    /** Bangladesh numbers → 8801XXXXXXXXX (the format every BD gateway expects). */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '880')) {
            return $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '88'.$digits;
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '880'.$digits;
        }

        return $digits;
    }

    /** Send through a specific gateway (used by the test form + sendViaDefault). */
    public function send(SmsGateway $gateway, string $to, string $message, ?string $templateKey = null, ?int $userId = null): array
    {
        $phone = $this->normalizePhone($to);
        $message = trim($message);

        $result = ['ok' => false, 'response' => null, 'http_status' => null, 'error' => null];

        if ($phone === '' || strlen($phone) < 11) {
            $result['error'] = 'Enter a valid mobile number (e.g. 01712345678 or 8801712345678).';
        } elseif ($message === '') {
            $result['error'] = 'The message text is empty.';
        } elseif (! $driver = $this->driver($gateway->driver)) {
            $result['error'] = 'No SMS driver is available for '.$gateway->name.'.';
        } else {
            try {
                $result = $driver->send($gateway->creds(), $phone, $message);
            } catch (\Throwable $e) {
                $result = ['ok' => false, 'response' => null, 'http_status' => null, 'error' => $e->getMessage()];
            }
        }

        $ok = (bool) ($result['ok'] ?? false);
        $httpStatus = $result['http_status'] ?? null;
        $response = isset($result['response']) && $result['response'] !== null ? (string) $result['response'] : null;
        $error = $ok ? null : Str::limit((string) ($result['error'] ?? 'The gateway did not accept the message.'), 480, '');

        $log = SmsLog::query()->create([
            'gateway_code' => $gateway->code,
            'gateway_name' => $gateway->name,
            'to_phone' => $phone,
            'message' => $message,
            'template_key' => $templateKey,
            'status' => $ok ? 'sent' : 'failed',
            'http_status' => $httpStatus,
            'provider_response' => $response !== null ? Str::limit($response, 60000, '') : null,
            'error' => $error,
            'user_id' => $userId,
        ]);

        return [
            'ok' => $ok,
            'message' => $ok
                ? 'SMS sent to '.$phone.' via '.$gateway->name.'.'
                : 'SMS failed via '.$gateway->name.': '.$error,
            'log' => $log,
            'http_status' => $httpStatus,
            'response' => $response,
        ];
    }

    /** Send through the active default gateway. Does not log when no gateway is active. */
    public function sendViaDefault(string $to, string $message, ?string $templateKey = null, ?int $userId = null): array
    {
        $gateway = $this->activeGateway();
        if (! $gateway) {
            return ['ok' => false, 'message' => 'No active SMS gateway is configured — activate one under SMS & Mail → SMS Gateways.', 'log' => null];
        }

        return $this->send($gateway, $to, $message, $templateKey, $userId);
    }

    /** Admin "Send test SMS" button — sends via that gateway even if it is not the active one. */
    public function test(SmsGateway $gateway, string $to, string $message): array
    {
        $result = $this->send($gateway, $to, $message, 'test');

        $gateway->forceFill([
            'last_tested_at' => now(),
            'last_test_ok' => $result['ok'],
            'last_test_message' => Str::limit($result['message'], 480, ''),
        ])->save();

        return $result;
    }

    /** Render an active sms_templates row and send it via the default gateway (null when paused/missing). */
    public function sendTemplate(string $templateKey, string $to, array $vars = [], ?int $userId = null): ?array
    {
        $template = SmsTemplate::query()->where('key', $templateKey)->where('is_active', true)->first();
        if (! $template) {
            return null;
        }

        return $this->sendViaDefault($to, $template->render($vars), $templateKey, $userId);
    }
}
