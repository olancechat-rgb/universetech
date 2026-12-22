<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Held (parked) POS cart (Phase 13) — cashier can park a sale and resume it later.
 */
class PosHold extends Model
{
    protected $fillable = ['warehouse_id', 'user_id', 'label', 'payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Total number of units in the parked cart (for the hold chips). */
    public function itemCount(): int
    {
        return (int) collect($this->payload['items'] ?? [])->sum(fn ($row) => (int) ($row['quantity'] ?? 0));
    }
}
