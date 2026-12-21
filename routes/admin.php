<?php

use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.attempt');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware('role:admin,admin')->group(function () {
    Route::view('/', 'admin.dashboard', ['dashSection' => 'admin'])->name('admin.dashboard');
});
