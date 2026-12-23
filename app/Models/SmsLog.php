<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Phase 22C — every outgoing SMS attempt with the provider's raw response. */
class SmsLog extends Model
{
    protected $fillable = [
        'gateway_code', 'gateway_name', 'to_phone', 'message', 'template_key', 'status',
        'http_status', 'provider_response', 'error', 'user_id',
    ];

    protected function casts(): array
    {
        return ['http_status' => 'integer'];
    }

    public function statusLabel(): string
    {
        return $this->status === 'sent' ? 'Sent' : 'Failed';
    }

    public function statusTone(): string
    {
        return $this->status === 'sent' ? 'success' : 'danger';
    }
}
