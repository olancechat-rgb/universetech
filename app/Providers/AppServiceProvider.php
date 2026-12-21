<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Popup;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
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
