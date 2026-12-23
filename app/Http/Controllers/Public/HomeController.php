<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        $card = fn () => Product::query()
            ->active()
            ->withCardAggregates()
            ->with(['brand', 'category']);

        return view('public.home', [
            // Phase 23 — editable hero slider slides + the two stacked side cards (Admin → Banners)
            'slides' => Banner::query()->visible()->where('position', Banner::POSITION_HERO_MAIN)->ordered()->get(),
            'sideCards' => Banner::query()->visible()->where('position', Banner::POSITION_HERO_SIDE)->ordered()->take(2)->get(),
            'featured' => $card()->featured()->orderByDesc('id')->take(12)->get(),
            'laptops' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'laptop'))->orderByDesc('id')->take(10)->get(),
            'desktops' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'desktop'))->orderByDesc('id')->take(10)->get(),
            'gaming' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'gaming'))->orderByDesc('id')->take(10)->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->take(14)->get(['id', 'name', 'slug']),
        ]);
    }
}
