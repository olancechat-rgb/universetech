<?php

use Illuminate\Support\Facades\Route;

Route::middleware('role:web,customer')->group(function () {
    Route::view('/', 'account.dashboard', ['dashSection' => 'account'])->name('account.dashboard');
});
