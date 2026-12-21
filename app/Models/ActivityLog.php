<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'properties', 'ip'];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function log(string $action, ?int $userId = null, array $properties = [], ?string $ip = null): self
    {
        return static::create([
            'user_id' => $userId,
            'action' => $action,
            'properties' => $properties ?: null,
            'ip' => $ip,
        ]);
    }
}
