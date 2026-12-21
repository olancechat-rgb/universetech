<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PayoutController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\RmaController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.attempt');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth:admin', 'role:admin,admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::middleware('admin.can:orders.manage')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel');
        Route::post('/orders/{order}/reassign', [OrderController::class, 'reassign'])->name('admin.orders.reassign');
    });

    Route::middleware('admin.can:customers.manage')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('admin.customers');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('admin.customers.show');
        Route::post('/customers/{customer}/toggle', [CustomerController::class, 'toggle'])->whereNumber('customer')->name('admin.customers.toggle');
    });

    Route::middleware('admin.can:vendors.manage')->group(function () {
        Route::get('/merchants', [MerchantController::class, 'index'])->name('admin.merchants');
        Route::get('/merchants/{merchant}', [MerchantController::class, 'show'])->name('admin.merchants.show');
        Route::get('/merchants/{merchant}/documents/{document}', [MerchantController::class, 'document'])->whereNumber('document')->name('admin.merchants.document');
        Route::post('/merchants/{merchant}/approve', [MerchantController::class, 'approve'])->name('admin.merchants.approve');
        Route::post('/merchants/{merchant}/reject', [MerchantController::class, 'reject'])->name('admin.merchants.reject');
        Route::post('/merchants/{merchant}/suspend', [MerchantController::class, 'toggleSuspend'])->name('admin.merchants.suspend');
    });

    Route::middleware('admin.can:reviews.moderate')->group(function () {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('admin.reviews');
        Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('admin.reviews.approve');
        Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject'])->name('admin.reviews.reject');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('admin.reviews.destroy');
    });

    Route::middleware('admin.can:orders.refund')->group(function () {
        Route::get('/rmas', [RmaController::class, 'index'])->name('admin.rmas');
        Route::post('/rmas/{rma}/approve', [RmaController::class, 'approve'])->name('admin.rmas.approve');
        Route::post('/rmas/{rma}/reject', [RmaController::class, 'reject'])->name('admin.rmas.reject');
        Route::post('/rmas/{rma}/complete', [RmaController::class, 'complete'])->name('admin.rmas.complete');
    });

    Route::middleware('admin.can:payouts.manage')->group(function () {
        Route::get('/payouts', [PayoutController::class, 'index'])->name('admin.payouts');
        Route::post('/payouts/{payout}/pay', [PayoutController::class, 'pay'])->name('admin.payouts.pay');
        Route::post('/payouts/{payout}/reject', [PayoutController::class, 'reject'])->name('admin.payouts.reject');
    });

    Route::middleware('admin.can:catalog.manage')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('admin.products');
        Route::get('/products/create', [ProductController::class, 'create'])->name('admin.products.create');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('admin.products.edit');
        Route::post('/products', [ProductController::class, 'store'])->name('admin.products.store');
        Route::post('/products/{product}', [ProductController::class, 'update'])->name('admin.products.update');
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('admin.products.toggle');
        Route::post('/products/{product}/featured', [ProductController::class, 'toggleFeatured'])->name('admin.products.featured');

        Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories');
        Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
        Route::post('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
        Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('admin.categories.toggle');
    });

    Route::middleware('admin.can:coupons.manage')->group(function () {
        Route::get('/coupons', [CouponController::class, 'index'])->name('admin.coupons');
        Route::post('/coupons', [CouponController::class, 'store'])->name('admin.coupons.store');
        Route::post('/coupons/{coupon}', [CouponController::class, 'update'])->name('admin.coupons.update');
        Route::post('/coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('admin.coupons.toggle');
        Route::delete('/coupons/{coupon}', [CouponController::class, 'destroy'])->name('admin.coupons.destroy');
    });

    Route::middleware('admin.can:banners.manage')->group(function () {
        Route::get('/banners', [BannerController::class, 'index'])->name('admin.banners');
        Route::post('/banners', [BannerController::class, 'store'])->name('admin.banners.store');
        Route::post('/banners/{banner}', [BannerController::class, 'update'])->name('admin.banners.update');
        Route::post('/banners/{banner}/toggle', [BannerController::class, 'toggle'])->name('admin.banners.toggle');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('admin.banners.destroy');
    });

    Route::middleware('admin.can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports');
    });

    Route::middleware('admin.can:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('admin.settings');
        Route::post('/settings', [SettingController::class, 'update'])->name('admin.settings.update');
    });
});
