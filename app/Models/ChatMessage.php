<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Phase 17 — one message inside a Live Chat conversation.
 *
 * sender: visitor | staff | ai | system
 * meta:   JSON bag (provider, model, tool calls, usage, greeting flag ...)
 */
class ChatMessage extends Model
{
    public const SENDER_VISITOR = 'visitor';
    public const SENDER_STAFF = 'staff';
    public const SENDER_AI = 'ai';
    public const SENDER_SYSTEM = 'system';

    protected $fillable = ['conversation_id', 'sender', 'body', 'meta', 'admin_id', 'is_read'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_read' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'conversation_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function scopeFromVisitor($query)
    {
        return $query->where('sender', self::SENDER_VISITOR);
    }
}
