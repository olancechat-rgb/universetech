<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attribute extends Model
{
    public const TYPE_COLOR = 'color';
    public const TYPE_PILL = 'pill';

    protected $fillable = ['name', 'slug', 'input_type', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class)->orderBy('position')->orderBy('label');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
