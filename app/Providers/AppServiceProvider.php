<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Popup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Phase 26 — independent rate-limit buckets per flow. Laravel's numeric
        // "throttle:X,Y" shares one counter per IP across every route that uses
        // it, so one busy flow (cart, chat, login attempts…) would lock out all
        // the others with surprise 429s. Named limiters each get their own key.
        $limiters = [
            'customer-login' => [10, 1], 'customer-register' => [5, 1],
            'vendor-login' => [10, 1], 'vendor-register' => [5, 1],
            'admin-login' => [10, 1],
            'customer-otp-send' => [5, 1], 'customer-otp-verify' => [10, 1],
            'vendor-otp-send' => [5, 1], 'vendor-otp-verify' => [10, 1],
            'admin-otp-send' => [5, 1], 'admin-otp-verify' => [10, 1],
            'admin-two-factor-confirm' => [10, 1],
            'forgot-password' => [5, 1], 'reset-password' => [5, 1],
            'review-submit' => [5, 1], 'buy-now' => [20, 1],
            'popup-impression' => [60, 1], 'popup-click' => [30, 1],
            'cart-add' => [60, 1], 'cart-coupon' => [10, 1], 'checkout' => [10, 1],
            'pay-manual' => [10, 1], 'pay-gateway' => [20, 1],
            'contact-form' => [5, 1], 'servicing-form' => [5, 1],
            'chat-start' => [30, 1], 'chat-messages' => [240, 1], 'chat-send' => [60, 1],
            'wishlist-toggle' => [30, 1], 'return-request' => [10, 1],
        ];
        foreach ($limiters as $name => [$maxAttempts, $decayMinutes]) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinutes($decayMinutes, $maxAttempts)->by($request->ip()));
        }

        // Phase 10 — currency + timezone presentation helpers.
        Blade::directive('money', fn (string $expression) => "<?php echo e(\\App\\Support\\Money::format({$expression})); ?>");
        Blade::directive('dt', fn (string $expression) => "<?php echo e(\\App\\Support\\Clock::display({$expression})); ?>");

        // Shared navigation categories for the public layout (catbar + drawer).
        // NOTE: the database cache driver cannot unserialize Eloquent models —
        // always cache plain arrays and hydrate where needed.
        View::composer(['layouts.public', 'partials.public.*'], function ($view) {
            $view->with('navCategories', Cache::remember(
                'nav.categories.v2',
                3600,
                fn () => Category::topLevel()
                    ->map(fn ($category) => ['name' => $category->name, 'slug' => $category->slug])
                    ->all(),
            ));

            // Phase 10 — marketing popups that may show on this request (cached plain arrays).
            $view->with('popupCandidates', Popup::candidatesFor(request()));
        });
    }
}
