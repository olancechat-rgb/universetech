<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth('web')->user();

        $orders = $user->orders()->latest('placed_at')->take(5)->get();
        $openOrders = $user->orders()
            ->whereIn('status', [\App\Models\Order::STATUS_PENDING, \App\Models\Order::STATUS_CONFIRMED, \App\Models\Order::STATUS_PROCESSING, \App\Models\Order::STATUS_SHIPPED])
            ->count();
        $lifetimeSpend = (float) $user->orders()
            ->whereNotIn('status', [\App\Models\Order::STATUS_CANCELLED, \App\Models\Order::STATUS_RETURNED])
            ->sum('total');

        return view('account.dashboard', [
            'orders' => $orders,
            'openOrders' => $openOrders,
            'lifetimeSpend' => $lifetimeSpend,
            'orderCount' => $user->orders()->count(),
            'wishlistCount' => $user->wishlists()->count(),
            'points' => (int) $user->reward_points,
            'reviewCount' => $user->reviews()->count(),
        ]);
    }
}
