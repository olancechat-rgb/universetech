<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    public const TYPES = [
        'adjustment' => 'Adjustment (count correction)',
        'damage' => 'Damage / loss',
        'opening' => 'Opening stock',
        'return' => 'Customer return',
    ];

    /** type → [pill class, label] */
    public const TONES = [
        'adjustment' => ['info', 'Adjustment'],
        'damage' => ['danger', 'Damage'],
        'opening' => ['muted', 'Opening'],
        'return' => ['success', 'Return'],
    ];

    protected $fillable = [
        'adjustment_no', 'warehouse_id', 'type', 'reason', 'note', 'created_by', 'adjusted_at',
    ];

    protected function casts(): array
    {
        return ['adjusted_at' => 'datetime'];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function typeClass(): string
    {
        return self::TONES[$this->type][0] ?? 'muted';
    }

    public function typeShort(): string
    {
        return self::TONES[$this->type][1] ?? ucfirst((string) $this->type);
    }
}
