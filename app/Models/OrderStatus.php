<?php

namespace App\Models;

use App\Services\OrderStatusService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Order status dictionary (Phase 11A). Rows are editable from Admin → Order Statuses;
 * the active list, colours and hooks are resolved through OrderStatusService.
 */
class OrderStatus extends Model
{
    protected $fillable = [
        'key', 'name', 'color', 'state_group', 'counts_as_sale',
        'is_default', 'is_system', 'notify_customer', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'counts_as_sale' => 'boolean',
            'is_default' => 'boolean',
            'is_system' => 'boolean',
            'notify_customer' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $flush = static function (): void {
            app(OrderStatusService::class)->flush();
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'status', 'key');
    }

    public function groupLabel(): string
    {
        return OrderStatusService::GROUPS[$this->state_group] ?? ucfirst($this->state_group);
    }
}
