<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\CustomerPasswordController;
use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CategoryController;
use App\Http\Controllers\Public\CheckoutController;
use App\Http\Controllers\Public\CompareController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LiveChatController;
use App\Http\Controllers\Public\OffersController;
use App\Http\Controllers\Public\OrderSuccessController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PaymentController;
use App\Http\Controllers\Public\PcBuilderController;
use App\Http\Controllers\Public\PopupController;
use App\Http\Controllers\Public\ProductController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\ServicingController;
use App\Services\CartService;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/* ---------- Phase 2: public catalog ---------- */
Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('public.category.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('public.product.show');
Route::post('/product/{slug}/review', [ProductController::class, 'storeReview'])
    ->middleware(['auth:web', 'throttle:5,1'])->name('public.product.review');
Route::post('/product/{slug}/buy', [ProductController::class, 'buy'])
    ->middleware('throttle:20,1')->name('public.product.buy');

Route::get('/search', [SearchController::class, 'index'])->name('public.search');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->name('public.search.suggest');

Route::get('/compare', [CompareController::class, 'index'])->name('public.compare.index');
Route::get('/compare/add/{slug}', [CompareController::class, 'add'])->name('public.compare.add');
Route::get('/compare/remove/{id}', [CompareController::class, 'remove'])->name('public.compare.remove');
Route::get('/compare/clear', [CompareController::class, 'clear'])->name('public.compare.clear');

Route::get('/pc-builder', [PcBuilderController::class, 'index'])->name('public.pc-builder');

/* ---------- Phase 10: marketing popup tracking ---------- */
Route::post('/popup/{popup}/impression', [PopupController::class, 'impression'])
    ->middleware('throttle:60,1')->name('public.popup.impression');
Route::post('/popup/{popup}/click', [PopupController::class, 'click'])
    ->middleware('throttle:30,1')->name('public.popup.click');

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

/* ---------- Phase 11B: payment page + gateway callbacks ---------- */
Route::get('/pay/{orderNo}', [PaymentController::class, 'show'])->name('public.pay.show');
Route::post('/pay/{orderNo}/manual', [PaymentController::class, 'submitManual'])->middleware('throttle:10,1')->name('public.pay.manual');
Route::post('/pay/{orderNo}/gateway/{code}', [PaymentController::class, 'gateway'])->middleware('throttle:20,1')->name('public.pay.gateway');
Route::match(['get', 'post'], '/payment/{gateway}/{action}', [PaymentController::class, 'callback'])->name('public.payment.callback');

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

/* ---------- Phase 7: CMS pages, blog, contact, offers, service ---------- */
Route::get('/blog', [BlogController::class, 'index'])->name('public.blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('public.blog.show');

Route::get('/contact', [ContactController::class, 'index'])->name('public.contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('public.contact.store');

Route::get('/offers', [OffersController::class, 'index'])->name('public.offers');

Route::get('/servicing', [ServicingController::class, 'index'])->name('public.servicing');
Route::post('/servicing', [ServicingController::class, 'store'])->middleware('throttle:5,1')->name('public.servicing.store');

/* ---------- Phase 17: public Live Chat widget (AI auto-reply + manual staff inbox) ---------- */
Route::prefix('livechat')->name('public.livechat.')->group(function () {
    Route::post('/start', [LiveChatController::class, 'start'])->middleware('throttle:30,1')->name('start');
    Route::get('/{token}/messages', [LiveChatController::class, 'messages'])->where('token', '[a-f0-9]{64}')->middleware('throttle:240,1')->name('messages');
    Route::post('/{token}/send', [LiveChatController::class, 'send'])->where('token', '[a-f0-9]{64}')->middleware('throttle:60,1')->name('send');
});

Route::get('/{cmsPage}', [PageController::class, 'show'])
    ->where('cmsPage', 'about|terms|privacy|return-policy|faq')
    ->name('public.page');
// account pages are real routes now (routes/account.php)
// vendor pages are real routes now (routes/vendor.php)
// admin pages are real routes now (routes/admin.php)
