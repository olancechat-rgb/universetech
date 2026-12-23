<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    public const POSITION_HERO_MAIN = 'hero_main';
    public const POSITION_HERO_SIDE = 'hero_side';
    public const POSITION_STRIP = 'strip';
    public const POSITION_CATEGORY_TOP = 'category_top';

    public const MODE_TEXT = 'text';
    public const MODE_IMAGE = 'image';

    /** Positions exposed in the admin banner manager (key => [label, hint]). */
    public const POSITIONS = [
        self::POSITION_HERO_MAIN => ['label' => 'Hero slider', 'hint' => 'Big slides on the home page, left of the side cards.'],
        self::POSITION_HERO_SIDE => ['label' => 'Side card', 'hint' => 'Stacked cards to the right of the slider — the first two live cards are shown.'],
        self::POSITION_STRIP => ['label' => 'Offers page strip', 'hint' => 'Small promo cards across the top of the Latest Offers page.'],
    ];

    public const MODES = [
        self::MODE_TEXT => 'Text-generated banner',
        self::MODE_IMAGE => 'Uploaded image banner',
    ];

    /**
     * Gradient presets for text-generated banners (key => [label, css]).
     * Keep the first three identical to the original .slide-winter / .slide-tech / .slide-gaming.
     */
    public const TONES = [
        'winter' => ['label' => 'Winter purple', 'css' => 'linear-gradient(115deg, #40266b 0%, #62359c 55%, #7d43b8 100%)'],
        'tech' => ['label' => 'Deep tech blue', 'css' => 'linear-gradient(115deg, #16202e 0%, #1d3a5f 60%, #1a6ee0 130%)'],
        'gaming' => ['label' => 'Gaming orange', 'css' => 'linear-gradient(115deg, #d5541a 0%, #c23a1c 55%, #8e1f14 100%)'],
        'royal' => ['label' => 'Royal blue', 'css' => 'linear-gradient(130deg, #12406e 0%, #1a6ee0 90%)'],
        'sunset' => ['label' => 'Sunset coral', 'css' => 'linear-gradient(130deg, #b8451a 0%, #f26522 90%)'],
        'ocean' => ['label' => 'Ocean teal', 'css' => 'linear-gradient(115deg, #0b3d3a 0%, #0f766e 60%, #14b8a6 130%)'],
        'rose' => ['label' => 'Rose red', 'css' => 'linear-gradient(115deg, #7f1d1d 0%, #be123c 60%, #e11d48 100%)'],
        'midnight' => ['label' => 'Midnight slate', 'css' => 'linear-gradient(115deg, #0f172a 0%, #1e293b 60%, #334155 100%)'],
    ];

    public const DEFAULT_TONE = 'tech';

    /** Inline SVG illustration presets for text-generated banners (art key => label). */
    public const ARTS = [
        'mega' => 'Mega sale badge',
        'laptop' => 'Laptop',
        'gamepad' => 'Gamepad',
    ];

    protected $fillable = [
        'title', 'subtitle', 'badge', 'cta_label', 'link', 'position', 'mode', 'image_path', 'image_alt',
        'tone', 'art', 'sort_order', 'starts_at', 'expires_at', 'is_active',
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

    /** Live right now: active flag + inside the optional start/end window. */
    public function scopeVisible(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isImage(): bool
    {
        return $this->mode === self::MODE_IMAGE && $this->imageUrl() !== null;
    }

    /** Blade template key used by partials/public/banner-art.blade.php. */
    public function artKey(): ?string
    {
        return $this->art && isset(self::ARTS[$this->art]) ? $this->art : null;
    }

    /** Inline CSS gradient for a text-generated banner / side card. */
    public function toneGradient(): string
    {
        $key = $this->tone && isset(self::TONES[$this->tone]) ? $this->tone : self::DEFAULT_TONE;

        return self::TONES[$key]['css'];
    }

    public function toneLabel(): string
    {
        $key = $this->tone && isset(self::TONES[$this->tone]) ? $this->tone : self::DEFAULT_TONE;

        return self::TONES[$key]['label'];
    }

    public function imageUrl(): ?string
    {
        $path = trim((string) $this->image_path);
        if ($path === '') {
            return null;
        }

        return Storage::disk('public')->exists($path) ? asset('storage/'.$path) : null;
    }

    public function imageAlt(): string
    {
        $alt = trim((string) $this->image_alt);

        return $alt !== '' ? $alt : (string) $this->title;
    }

    /** Scheduled / expired / hidden / live — computed from the flag and window. */
    public function statusKey(): string
    {
        if (! $this->is_active) {
            return 'hidden';
        }
        $now = now();
        if ($this->starts_at && $this->starts_at->gt($now)) {
            return 'scheduled';
        }
        if ($this->expires_at && $this->expires_at->lt($now)) {
            return 'expired';
        }

        return 'live';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'live' => 'Live',
            'scheduled' => 'Scheduled',
            'expired' => 'Expired',
            default => 'Hidden',
        };
    }

    public function statusPill(): string
    {
        return match ($this->statusKey()) {
            'live' => 'success',
            'scheduled' => 'info',
            'expired' => 'danger',
            default => 'muted',
        };
    }

    public function windowLabel(): string
    {
        if (! $this->starts_at && ! $this->expires_at) {
            return 'Always on';
        }
        $from = $this->starts_at ? \App\Support\Clock::display($this->starts_at, 'd M Y') : '∞';
        $to = $this->expires_at ? \App\Support\Clock::display($this->expires_at, 'd M Y') : '∞';

        return $from.' → '.$to;
    }
}
