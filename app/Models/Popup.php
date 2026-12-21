<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Popup extends Model
{
    public const CACHE_KEY = 'popups.live.v1';

    public const TRIGGERS = [
        'delay' => 'After a delay',
        'on_load' => 'On page load',
        'exit_intent' => 'Exit intent (mouse leaves the window)',
        'scroll' => 'On scroll depth',
    ];

    public const FREQUENCIES = [
        'always' => 'Always (every page view)',
        'once_session' => 'Once per browser session',
        'once_day' => 'Once per day',
        'once_week' => 'Once per week',
        'once_user' => 'Once per logged-in customer',
    ];

    public const SCOPES = [
        'all' => 'Every page (checkout excluded)',
        'home' => 'Home page',
        'category' => 'Category pages',
        'product' => 'Product pages',
        'cart' => 'Cart page',
        'checkout' => 'Checkout & order pages',
        'custom' => 'Custom paths',
    ];

    protected $fillable = [
        'title', 'body', 'image_path', 'button_text', 'button_url', 'new_tab',
        'trigger_type', 'trigger_value', 'frequency', 'page_scope', 'page_paths',
        'start_at', 'end_at', 'is_active', 'sort_order', 'impressions', 'clicks',
    ];

    protected function casts(): array
    {
        return [
            'new_tab' => 'boolean',
            'is_active' => 'boolean',
            'trigger_value' => 'integer',
            'sort_order' => 'integer',
            'impressions' => 'integer',
            'clicks' => 'integer',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    /** @var array{0:string,1:array<int, array<string, mixed>>}|null per-request memo */
    private static ?array $candidatesMemo = null;

    protected static function booted(): void
    {
        static::$candidatesMemo = null;
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function views(): HasMany
    {
        return $this->hasMany(PopupView::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** Is the popup inside its active window right now? */
    public function isLive(): bool
    {
        $now = now();

        return $this->is_active
            && ($this->start_at === null || $this->start_at->lte($now))
            && ($this->end_at === null || $this->end_at->gte($now));
    }

    public function triggerSummary(): string
    {
        return match ($this->trigger_type) {
            'delay' => 'After '.max(0, (int) $this->trigger_value).'s',
            'scroll' => 'At '.max(0, (int) $this->trigger_value).'% scroll',
            'on_load' => 'On page load',
            'exit_intent' => 'Exit intent',
            default => (string) $this->trigger_type,
        };
    }

    /**
     * Payload handed to public/js/popup.js (plain array — safe for the DB cache driver).
     *
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'image' => $this->imageUrl(),
            'button_text' => $this->button_text,
            'button_url' => $this->button_url,
            'new_tab' => (bool) $this->new_tab,
            'trigger_type' => $this->trigger_type ?: 'delay',
            'trigger_value' => (int) ($this->trigger_value ?? 0),
            'frequency' => $this->frequency ?: 'once_session',
            'page_scope' => $this->page_scope ?: 'all',
            'page_paths' => $this->page_paths,
            'click_url' => route('public.popup.click', $this->id),
        ];
    }

    /**
     * All live popups as cached plain arrays, ordered by sort_order.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function liveCandidates(): array
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            $now = now();

            return static::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('end_at')->orWhere('end_at', '>=', $now))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (Popup $p) => $p->toFrontendArray())
                ->all();
        });
    }

    /**
     * Popups that may show on the current request path (scope + once_user memory applied).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function candidatesFor(Request $request): array
    {
        $path = trim($request->path(), '/');
        $userId = auth('web')->id();
        $memoKey = $path.'|'.($userId ?? 0);
        if (static::$candidatesMemo !== null && static::$candidatesMemo[0] === $memoKey) {
            return static::$candidatesMemo[1];
        }

        $all = static::liveCandidates();
        if ($all === []) {
            static::$candidatesMemo = [$memoKey, []];

            return [];
        }

        $seen = [];
        if ($userId && collect($all)->contains(fn ($p) => ($p['frequency'] ?? '') === 'once_user')) {
            $seen = PopupView::query()->where('user_id', $userId)->pluck('popup_id')->flip()->all();
        }

        $out = [];
        foreach ($all as $popup) {
            $scope = (string) ($popup['page_scope'] ?? 'all');
            $frequency = (string) ($popup['frequency'] ?? 'always');

            if ($frequency === 'once_user' && $userId && isset($seen[$popup['id']])) {
                continue;
            }
            // Checkout / order pages never get popups unless a popup explicitly targets them.
            if (static::isCheckoutPath($path) && ! in_array($scope, ['checkout', 'custom'], true)) {
                continue;
            }
            if (! static::matchesScope($scope, (string) ($popup['page_paths'] ?? ''), $path)) {
                continue;
            }
            $out[] = $popup;
        }

        static::$candidatesMemo = [$memoKey, $out];

        return $out;
    }

    public static function isCheckoutPath(string $path): bool
    {
        return $path === 'checkout' || str_starts_with($path, 'checkout/') || str_starts_with($path, 'order/');
    }

    public static function matchesScope(string $scope, string $paths, string $path): bool
    {
        return match ($scope) {
            'all' => true,
            'home' => $path === '',
            'category' => $path === 'category' || str_starts_with($path, 'category/'),
            'product' => str_starts_with($path, 'product/'),
            'cart' => $path === 'cart',
            'checkout' => static::isCheckoutPath($path),
            'custom' => static::matchesCustomPaths($paths, $path),
            default => false,
        };
    }

    protected static function matchesCustomPaths(string $paths, string $path): bool
    {
        foreach (preg_split('/[\r\n,]+/', $paths) ?: [] as $pattern) {
            $pattern = trim($pattern);
            $pattern = trim($pattern, '/');
            if ($pattern === '') {
                continue;
            }
            if ($pattern === '*') {
                return true;
            }
            if (str_contains($pattern, '*')) {
                if (str_ends_with($pattern, '/*')) {
                    // "blog/*" covers the index (blog) and everything below it (blog/post-slug)
                    $regex = '#^'.preg_quote(substr($pattern, 0, -2), '#').'(/.*)?$#i';
                } else {
                    $regex = '#^'.str_replace('\*', '.*', preg_quote($pattern, '#')).'$#i';
                }
                if (preg_match($regex, $path)) {
                    return true;
                }
                continue;
            }
            if ($path === $pattern || str_starts_with($path, $pattern.'/')) {
                return true;
            }
        }

        return false;
    }
}
