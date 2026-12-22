<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Phase 17 — Live Chat conversation between one visitor (browser token) and the store:
 * AI auto-pilot and/or staff (admin users with livechat.view).
 */
class ChatConversation extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public const MODE_AUTO = 'auto';
    public const MODE_MANUAL = 'manual';

    protected $fillable = [
        'token', 'visitor_name', 'visitor_email', 'visitor_phone', 'user_id', 'department_id',
        'assigned_to', 'order_id', 'mode', 'status', 'ai_active', 'needs_human',
        'unread_for_admin', 'unread_for_visitor', 'last_message_at', 'last_message_preview',
        'visitor_ip', 'visitor_agent', 'page_url', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_active' => 'boolean',
            'needs_human' => 'boolean',
            'unread_for_admin' => 'integer',
            'unread_for_visitor' => 'integer',
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(ChatDepartment::class, 'department_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function visitorLabel(): string
    {
        $name = trim((string) $this->visitor_name);

        return $name !== '' ? $name : 'Visitor #'.$this->id;
    }

    /** True when the conversation is open and waiting for a human reply (AI paused / handover). */
    public function awaitingHuman(): bool
    {
        return $this->status === self::STATUS_OPEN && ! $this->ai_active;
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_OPEN);
    }
}
