<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\CompareController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OrderSuccessController;
use App\Http\Controllers\Public\PcBuilderController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\StubPageController;
use App\Services\CartService;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/* ---------- Phase 2: public catalog ---------- */
Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('public.category.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('public.product.show');
Route::post('/product/{slug}/review', [ProductController::class, 'storeReview'])
    ->middleware(['auth:web', 'throttle:5,1'])->name('public.product.review');

Route::get('/search', [SearchController::class, 'index'])->name('public.search');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('public.search.suggest');

Route::get('/compare', [CompareController::class, 'index'])->name('public.compare.index');
Route::get('/compare/add/{slug}', [CompareController::class, 'add'])->name('public.compare.add');
Route::get('/compare/remove/{id}', [CompareController::class, 'remove'])->name('public.compare.remove');
Route::get('/compare/clear', [CompareController::class, 'clear'])->name('public.compare.clear');

Route::get('/pc-builder', [PcBuilderController::class, 'index'])->name('public.pc-builder');

/* ---------- Phase 3: cart, checkout, orders ---------- */
Route::get('/cart', [CartController::class, 'index'])->name('public.cart.index');
Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1')->name('public.cart.add');
Route::post('/cart/item/{item}', [CartController::class, 'update'])->name('public.cart.update');
Route::post('/cart/item/{item}/remove', [CartController::class, 'remove'])->name('public.cart.remove');
Route::post('/cart/item/{item}/hub', [CartController::class, 'hub'])->name('public.cart.hub');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('public.cart.clear');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('public.cart.coupon');
Route::post('/cart/coupon/remove', [CartController::class, 'removeCoupon'])->name('public.cart.coupon.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('public.checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('public.checkout.store');

Route::get('/order/{orderNo}', [OrderSuccessController::class, 'show'])->name('public.order.success');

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
    'about', 'contact', 'faq', 'offers', 'blog', 'blog-post',
    'servicing', 'terms', 'privacy',
    'return-policy',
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
