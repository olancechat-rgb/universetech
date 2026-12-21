<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\StubPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/*
 * Phase 0 placeholder routes: every template page is reachable and renders
 * inside the public layout. Later phases replace these one by one with real
 * controllers (Phase 2: catalog, Phase 3: cart/checkout, Phase 4: account,
 * Phase 5: vendor, Phase 6: admin).
 */
$stubPages = [
    // public
    'about', 'contact', 'faq', 'offers', 'blog', 'blog-post', 'pc-builder',
    'compare', 'cart', 'checkout', 'login', 'register', 'forgot-password',
    'servicing', 'terms', 'privacy', 'return-policy', 'category', 'product', 'search',
    // account
    'account/orders', 'account/order-details', 'account/returns', 'account/wishlist',
    'account/reviews', 'account/wallet', 'account/profile', 'account/addresses',
    // vendor (template folder: merchant/)
    'vendor/register', 'vendor/products', 'vendor/product-form', 'vendor/orders',
    'vendor/inventory', 'vendor/payouts', 'vendor/reports', 'vendor/settings',
    // admin
    'admin/login', 'admin/categories', 'admin/products', 'admin/product-form',
    'admin/orders', 'admin/customers', 'admin/merchants', 'admin/reviews',
    'admin/coupons', 'admin/banners', 'admin/reports', 'admin/settings',
];

foreach ($stubPages as $page) {
    Route::get('/'.$page, StubPageController::class)
        ->name('stub.'.str_replace('/', '.', $page));
}
