<?php

use App\Http\Controllers\Auth\VendorAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [VendorAuthController::class, 'showLogin'])->name('vendor.login');
Route::post('/login', [VendorAuthController::class, 'login'])->middleware('throttle:10,1')->name('vendor.login.attempt');
Route::get('/register', [VendorAuthController::class, 'showRegister'])->name('vendor.register');
Route::post('/register', [VendorAuthController::class, 'register'])->middleware('throttle:5,1')->name('vendor.register.store');

Route::post('/logout', [VendorAuthController::class, 'logout'])->name('vendor.logout');

Route::middleware('role:vendor,vendor')->group(function () {
    Route::view('/', 'vendor.dashboard', ['dashSection' => 'vendor'])->name('vendor.dashboard');
});
