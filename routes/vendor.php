<?php

use App\Http\Controllers\Auth\VendorAuthController;
use App\Http\Controllers\Vendor\DashboardController;
use App\Http\Controllers\Vendor\ImpersonationController;
use App\Http\Controllers\Vendor\InventoryController;
use App\Http\Controllers\Vendor\OrderController;
use App\Http\Controllers\Vendor\PayoutController;
use App\Http\Controllers\Vendor\ProductController;
use App\Http\Controllers\Vendor\ReportController;
use App\Http\Controllers\Vendor\SettingController;
use App\Http\Controllers\Vendor\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [VendorAuthController::class, 'showLogin'])->name('vendor.login');
Route::post('/login', [VendorAuthController::class, 'login'])->middleware('throttle:10,1')->name('vendor.login.attempt');
Route::get('/register', [VendorAuthController::class, 'showRegister'])->name('vendor.register');
Route::post('/register', [VendorAuthController::class, 'register'])->middleware('throttle:5,1')->name('vendor.register.store');

Route::post('/logout', [VendorAuthController::class, 'logout'])->name('vendor.logout');

Route::middleware(['auth:vendor', 'role:vendor,vendor'])->group(function () {
    // Phase 24 — end "Login as merchant" impersonation (returns to the merchant profile in admin)
    Route::post('/stop-impersonating', [ImpersonationController::class, 'stop'])->name('vendor.impersonation.stop');

    // Verification screen stays reachable for non-approved vendors
    Route::get('/verification', [VerificationController::class, 'index'])->name('vendor.verification');
    Route::post('/verification', [VerificationController::class, 'submit'])->name('vendor.verification.submit');

    Route::middleware('vendor.approved')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('vendor.dashboard');

        Route::get('/orders', [OrderController::class, 'index'])->name('vendor.orders');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('vendor.orders.show');
        Route::post('/orders/{order}/advance', [OrderController::class, 'advance'])->name('vendor.orders.advance');

        Route::get('/products', [ProductController::class, 'index'])->name('vendor.products');
        Route::get('/inventory', [InventoryController::class, 'index'])->name('vendor.inventory');
        Route::post('/inventory', [InventoryController::class, 'store'])->name('vendor.inventory.store');
        Route::post('/inventory/{row}', [InventoryController::class, 'update'])->whereNumber('row')->name('vendor.inventory.update');

        Route::get('/payouts', [PayoutController::class, 'index'])->name('vendor.payouts');
        Route::post('/payouts', [PayoutController::class, 'request'])->name('vendor.payouts.request');

        Route::get('/reports', [ReportController::class, 'index'])->name('vendor.reports');

        Route::get('/settings', [SettingController::class, 'index'])->name('vendor.settings');
        Route::post('/settings', [SettingController::class, 'update'])->name('vendor.settings.update');
        Route::post('/settings/payout', [SettingController::class, 'updatePayout'])->name('vendor.settings.payout');
        Route::post('/settings/areas', [SettingController::class, 'storeArea'])->name('vendor.settings.areas');
        Route::post('/settings/areas/{area}/toggle', [SettingController::class, 'toggleArea'])->whereNumber('area')->name('vendor.settings.areas.toggle');
    });
});
