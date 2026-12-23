<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'model_number', 'serial_number', 'barcode', 'short_description',
        'description', 'price', 'old_price', 'warranty_months', 'is_active', 'is_featured',
        'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'old_price' => 'decimal:2',
            'warranty_months' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'view_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ProductImage::class)->where('is_primary', true);
    }

    /** The cover image (single row) — eager-loadable for listings. */
    public function coverImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /** Public URL of the cover image; null when the product has no uploaded photo yet (views fall back to the placeholder). */
    public function imageUrl(string $size = 'thumb'): ?string
    {
        $cover = $this->coverImage;

        return $cover ? $cover->url($size) : null;
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('position');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true);
    }

    public function vendorStocks(): HasMany
    {
        return $this->hasMany(ProductVendorStock::class)->where('is_active', true);
    }

    public function warehouseStocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    /** Display SKU — "UT-00036" (derived from the product id). */
    public function sku(): string
    {
        return 'UT-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Values offered on this product (flat). */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'attribute_value_product')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('attribute_values.attribute_id')
            ->orderBy('attribute_values.position');
    }

    /** Attributes assigned to this product with ONLY the values offered on it. */
    public function assignedAttributes()
    {
        $values = $this->attributeValues()->with('attribute')->get();

        return $values->groupBy(fn (AttributeValue $value) => $value->attribute_id)
            ->map(function ($group) {
                $attribute = $group->first()->attribute;
                $attribute->setRelation('assigned_values', $group->values());

                return $attribute;
            })
            ->filter(fn (Attribute $attribute) => $attribute !== null && $attribute->is_active)
            ->sortBy('position')
            ->values();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    /** Total stock across active hubs. */
    public function totalStock(): int
    {
        return (int) $this->vendorStocks()->sum('quantity');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /** Eager-load card aggregates in one query (stock, rating, review count). */
    public function scopeWithCardAggregates(Builder $query): Builder
    {
        return $query
            ->with('coverImage')
            ->withSum('vendorStocks as stock_total', 'quantity')
            ->withAvg('approvedReviews as rating_avg', 'rating')
            ->withCount('approvedReviews as reviews_count');
    }

    /** Spec rows grouped by group name, for spec tabs/compare. */
    public function specsByGroup(): array
    {
        return ProductSpec::query()
            ->where('product_id', $this->id)
            ->join('spec_groups', 'spec_groups.id', '=', 'product_specs.spec_group_id')
            ->orderBy('spec_groups.position')
            ->orderBy('product_specs.position')
            ->get(['spec_groups.name as group_name', 'product_specs.label', 'product_specs.value'])
            ->groupBy('group_name')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->label => ['label' => $r->label, 'value' => $r->value]])->all())
            ->all();
    }

    /** First three spec values joined with ·, used as the card meta line. */
    public function specSummary(): string
    {
        return $this->specs()->orderBy('position')->take(3)->pluck('value')->implode(' · ');
    }
}
