<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stock ledger row — every warehouse stock change writes one (Phase 12).
 */
class InventoryMovement extends Model
{
    public const TYPES = [
        'purchase' => 'Purchase received',
        'purchase_return' => 'Purchase return',
        'sale_pos' => 'POS sale',
        'sale_online' => 'Online sale',
        'transfer_out' => 'Transfer out',
        'transfer_in' => 'Transfer in',
        'adjustment_in' => 'Adjustment (+)',
        'adjustment_out' => 'Adjustment (−)',
        'damage' => 'Damage / loss',
        'return_in' => 'Return in',
        'opening' => 'Opening stock',
    ];

    /** type → [pill class, short label] */
    public const TONES = [
        'purchase' => ['success', 'Purchase'],
        'purchase_return' => ['danger', 'Purchase return'],
        'sale_pos' => ['info', 'POS sale'],
        'sale_online' => ['info', 'Online sale'],
        'transfer_out' => ['pending', 'Transfer out'],
        'transfer_in' => ['success', 'Transfer in'],
        'adjustment_in' => ['info', 'Adjustment +'],
        'adjustment_out' => ['pending', 'Adjustment −'],
        'damage' => ['danger', 'Damage'],
        'return_in' => ['success', 'Return in'],
        'opening' => ['muted', 'Opening'],
    ];

    protected $fillable = [
        'warehouse_id', 'product_id', 'variant_id', 'type', 'quantity_change', 'quantity_after',
        'unit_cost', 'reference_type', 'reference_id', 'note', 'user_id', 'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
            'unit_cost' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function typeClass(): string
    {
        return self::TONES[$this->type][0] ?? 'muted';
    }
}
