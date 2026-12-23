<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\ImpersonationController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ReturnController;
use App\Http\Controllers\Account\ReviewController;
use App\Http\Controllers\Account\WalletController;
use App\Http\Controllers\Account\WishlistController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', 'role:web,customer'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('account.dashboard');

    // Phase 22A — end "Login as customer" impersonation (returns to the admin customer profile)
    Route::post('/stop-impersonating', [ImpersonationController::class, 'stop'])->name('account.impersonation.stop');

    Route::get('/orders', [OrderController::class, 'index'])->name('account.orders');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('account.orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('account.orders.cancel');

    Route::get('/returns', [ReturnController::class, 'index'])->name('account.returns');
    Route::post('/returns', [ReturnController::class, 'store'])->middleware('throttle:return-request')->name('account.returns.store');

    Route::get('/wishlist', [WishlistController::class, 'index'])->name('account.wishlist');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->middleware('throttle:wishlist-toggle')->name('account.wishlist.toggle');

    Route::get('/reviews', [ReviewController::class, 'index'])->name('account.reviews');
    Route::get('/wallet', [WalletController::class, 'index'])->name('account.wallet');

    Route::get('/profile', [ProfileController::class, 'index'])->name('account.profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('account.profile.password');

    Route::get('/addresses', [AddressController::class, 'index'])->name('account.addresses');
    Route::post('/addresses', [AddressController::class, 'store'])->name('account.addresses.store');
    Route::post('/addresses/{address}', [AddressController::class, 'update'])->name('account.addresses.update');
    Route::post('/addresses/{address}/delete', [AddressController::class, 'destroy'])->name('account.addresses.delete');
    Route::post('/addresses/{address}/default', [AddressController::class, 'setDefault'])->name('account.addresses.default');
});
