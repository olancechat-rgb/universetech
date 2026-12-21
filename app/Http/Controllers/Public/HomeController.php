<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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
            'featured' => $card()->featured()->orderByDesc('id')->take(12)->get(),
            'laptops' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'laptop'))->orderByDesc('id')->take(10)->get(),
            'desktops' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'desktop'))->orderByDesc('id')->take(10)->get(),
            'gaming' => $card()->whereHas('category', fn ($q) => $q->where('slug', 'gaming'))->orderByDesc('id')->take(10)->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->take(14)->get(['id', 'name', 'slug']),
        ]);
    }
}
