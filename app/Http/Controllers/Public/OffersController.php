<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Product;
use App\Support\ProductCard;
use Illuminate\View\View;

class OffersController extends Controller
{
    public function index(): View
    {
        $deals = Product::query()->active()
            ->whereNotNull('old_price')->whereColumn('old_price', '>', 'price')
            ->withCardAggregates()
            ->orderByDesc('old_price')
            ->paginate(12);

        $featured = Product::query()->active()->featured()
            ->withCardAggregates()
            ->inRandomOrder()
            ->limit(6)
            ->get();

        return view('public.offers', [
            'deals' => $deals,
            'featured' => $featured,
            'stripBanners' => Banner::query()->visible()->where('position', Banner::POSITION_STRIP)->ordered()->get(),
            'title' => 'Latest Offers',
        ]);
    }
}
