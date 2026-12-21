<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    public const POSITION_HERO_MAIN = 'hero_main';
    public const POSITION_HERO_SIDE = 'hero_side';
    public const POSITION_CATEGORY_TOP = 'category_top';

    protected $fillable = [
        'title', 'subtitle', 'link', 'position', 'image_path', 'tone', 'sort_order',
        'starts_at', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
