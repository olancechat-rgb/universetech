<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Phase 17 — Live Chat University: a taught Q&A pair (question, answer, keywords, priority).
 * The KnowledgeBase matcher injects the best matches into the AI system prompt.
 */
class ChatKnowledge extends Model
{
    protected $fillable = [
        'department_id', 'category', 'question', 'answer', 'keywords', 'priority', 'is_active', 'usage_count',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'is_active' => 'boolean',
            'usage_count' => 'integer',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(ChatDepartment::class, 'department_id');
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
}
