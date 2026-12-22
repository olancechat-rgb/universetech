<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Phase 17 — Live Chat department: own system prompt, keyword routing, optional AI provider override.
 */
class ChatDepartment extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'system_prompt', 'keywords', 'ai_provider_id',
        'is_default', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'ai_provider_id');
    }

    public function knowledge(): HasMany
    {
        return $this->hasMany(ChatKnowledge::class, 'department_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function keywordList(): array
    {
        return array_values(array_filter(array_map(
            fn ($k) => mb_strtolower(trim($k)),
            explode(',', (string) $this->keywords),
        ), fn ($k) => $k !== ''));
    }

    public static function defaultDepartment(): ?self
    {
        return static::query()->where('is_active', true)->where('is_default', true)->orderBy('sort_order')->first()
            ?? static::query()->where('is_active', true)->orderBy('sort_order')->first();
    }
}
