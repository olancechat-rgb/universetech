<?php

namespace App\Providers;

use App\Models\Category;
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
        });
    }
}
