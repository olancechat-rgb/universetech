<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\StubPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/* ---------- Customer auth ---------- */
Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [CustomerAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('register');
Route::post('/register', [CustomerAuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout.customer');

Route::get('/forgot-password', [CustomerPasswordController::class, 'requestForm'])->name('password.request');
Route::post('/forgot-password', [CustomerPasswordController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [CustomerPasswordController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [CustomerPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');

/*
 * Phase 0 placeholder routes: remaining template pages render inside the
 * public layout. Later phases replace these one by one with real controllers
 * (Phase 2: catalog, Phase 3: cart/checkout, Phase 4: account, Phase 5: vendor,
 * Phase 6: admin).
 */
$stubPages = [
    // public
    'about', 'contact', 'faq', 'offers', 'blog', 'blog-post', 'pc-builder',
    'compare', 'cart', 'checkout', 'servicing', 'terms', 'privacy',
    'return-policy', 'category', 'product', 'search',
    // account
    'account/orders', 'account/order-details', 'account/returns', 'account/wishlist',
    'account/reviews', 'account/wallet', 'account/profile', 'account/addresses',
    // vendor
    'vendor/products', 'vendor/product-form', 'vendor/orders',
    'vendor/inventory', 'vendor/payouts', 'vendor/reports', 'vendor/settings',
    // admin
    'admin/categories', 'admin/products', 'admin/product-form',
    'admin/orders', 'admin/customers', 'admin/merchants', 'admin/reviews',
    'admin/coupons', 'admin/banners', 'admin/reports', 'admin/settings',
];

foreach ($stubPages as $page) {
    Route::get('/'.$page, StubPageController::class)
        ->name('stub.'.str_replace('/', '.', $page));
}
