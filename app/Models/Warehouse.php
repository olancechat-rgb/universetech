<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Company-owned warehouse / branch / showroom (Phase 12). Separate from vendor hubs.
 */
class Warehouse extends Model
{
    public const TYPES = [
        'central' => 'Central Warehouse',
        'branch' => 'Branch',
        'showroom' => 'Showroom',
        'hub' => 'Vendor Hub',
    ];

    /** Company-owned stock locations (everything except vendor hubs). */
    public const OWN_TYPES = [
        'central' => 'Central Warehouse',
        'branch' => 'Branch',
        'showroom' => 'Showroom',
    ];

    protected $fillable = [
        'name', 'code', 'type', 'division', 'city', 'area', 'address', 'phone',
        'manager_id', 'vendor_id', 'is_default', 'is_active', 'note',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function stock(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /** A vendor hub is a warehouse row (type hub) bound to one vendor (Phase 19). */
    public function isHub(): bool
    {
        return $this->type === 'hub';
    }

    public function scopeHubs($query)
    {
        return $query->where('type', 'hub');
    }

    public function scopeOwn($query)
    {
        return $query->where('type', '!=', 'hub');
    }

    /** The warehouse flagged is_default (first active one as fallback). */
    public static function defaultWarehouse(): ?self
    {
        return static::query()->where('is_default', true)->first()
            ?? static::query()->where('is_active', true)->orderBy('id')->first();
    }
}
