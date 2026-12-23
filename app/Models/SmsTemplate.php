<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Phase 22C — editable SMS message templates. The `key` ties a template to an event
 * (otp_code, welcome, password_reset, order_placed, order_confirmed, order_shipped,
 * order_delivered, order_cancelled, order_returned, payment_received).
 * Placeholders like {name}, {order_no}, {code} are replaced at send time.
 */
class SmsTemplate extends Model
{
    public const KEYS = [
        'otp_code' => ['label' => 'OTP / verification code', 'vars' => ['name', 'code', 'minutes']],
        'welcome' => ['label' => 'Customer welcome', 'vars' => ['name', 'url', 'hotline']],
        'password_reset' => ['label' => 'Password reset', 'vars' => ['name', 'email', 'reset_link', 'minutes']],
        'order_placed' => ['label' => 'Order placed', 'vars' => ['name', 'order_no', 'total', 'payment_method']],
        'order_confirmed' => ['label' => 'Order confirmed', 'vars' => ['name', 'order_no', 'total']],
        'order_shipped' => ['label' => 'Order shipped', 'vars' => ['name', 'order_no', 'courier', 'tracking']],
        'order_delivered' => ['label' => 'Order delivered', 'vars' => ['name', 'order_no', 'total']],
        'order_cancelled' => ['label' => 'Order cancelled', 'vars' => ['name', 'order_no', 'note']],
        'order_returned' => ['label' => 'Order returned', 'vars' => ['name', 'order_no', 'note']],
        'payment_received' => ['label' => 'Payment received', 'vars' => ['name', 'order_no', 'amount', 'payment_method']],
        'password_changed' => ['label' => 'Password changed', 'vars' => ['name', 'email', 'hotline']],
        'vendor_welcome' => ['label' => 'Vendor application received', 'vars' => ['name', 'shop_name', 'hotline']],
        'vendor_approved' => ['label' => 'Vendor approved', 'vars' => ['name', 'shop_name', 'hotline']],
        'vendor_rejected' => ['label' => 'Vendor application rejected', 'vars' => ['name', 'shop_name', 'note', 'hotline']],
    ];

    protected $fillable = ['key', 'name', 'description', 'body', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return string[] placeholder names used in a template body */
    public static function placeholdersIn(?string $text): array
    {
        preg_match_all('/\{([a-z_]+)\}/i', (string) $text, $m);

        return array_values(array_unique($m[1] ?? []));
    }

    /** Render the body with {placeholder} → value (missing values become an empty string). */
    public function render(array $vars): string
    {
        // global tokens available to every template (callers can override them)
        $globals = [
            'brand' => (string) (Setting::get('site_name') ?: config('app.name', 'Universe Tech')),
            'hotline' => (string) (Setting::get('hotline') ?: ''),
            'url' => url('/'),
        ];

        $replace = [];
        foreach ($vars + $globals as $key => $value) {
            $replace['{'.$key.'}'] = (string) ($value ?? '');
        }

        return strtr((string) $this->body, $replace);
    }
}
