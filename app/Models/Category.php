<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $fillable = ['parent_id', 'name', 'slug', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'parent_id' => 'integer',
            'position' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** IDs of this category and all its children (a top-level may have subs). */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->children()->pluck('id') as $childId) {
            $ids[] = $childId;
        }

        return $ids;
    }

    /** Top-level active categories in nav order. */
    public static function topLevel(): \Illuminate\Database\Eloquent\Collection
    {
        return static::query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('position')
            ->get();
    }

    public static function boot(): void
    {
        parent::boot();

        static::saving(function (self $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
}
