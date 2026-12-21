<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = auth('web')->user()->reviews()
            ->with('product.brand')
            ->latest()
            ->paginate(10);

        $all = auth('web')->user()->reviews;
        $approved = $all->where('status', \App\Models\Review::STATUS_APPROVED);
        $pending = $all->where('status', \App\Models\Review::STATUS_PENDING);
        $avg = $all->isNotEmpty() ? round($all->avg('rating'), 1) : 0.0;

        return view('account.reviews', [
            'reviews' => $reviews,
            'written' => $all->count(),
            'approved' => $approved->count(),
            'pending' => $pending->count(),
            'avg' => $avg,
            'points' => (int) auth('web')->user()->reward_points,
        ]);
    }
}
