<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Phase 22B — every courier API call (test / create_order / track) for auditing + debugging. */
class CourierApiLog extends Model
{
    protected $fillable = [
        'courier_id', 'courier_code', 'action', 'order_no', 'request', 'response',
        'http_status', 'ok', 'error', 'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'request' => 'array',
            'response' => 'array',
            'http_status' => 'integer',
            'ok' => 'boolean',
            'duration_ms' => 'integer',
        ];
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(Courier::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'test' => 'Connection test',
            'create_order' => 'Book parcel',
            'track' => 'Track status',
            default => ucfirst(str_replace('_', ' ', (string) $this->action)),
        };
    }
}
