<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\RewardEvent;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(): View
    {
        $user = auth('web')->user();

        $events = $user->rewardEvents()->latest()->paginate(12);
        $lifetime = (int) $user->rewardEvents()->sum('points');
        $redeemed = (int) $user->rewardEvents()->where('points', '<', 0)->sum('points');

        return view('account.wallet', [
            'events' => $events,
            'balance' => (int) $user->reward_points,
            'lifetime' => $lifetime,
            'redeemed' => abs($redeemed),
        ]);
    }
}
