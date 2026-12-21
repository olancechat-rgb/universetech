<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'account.dashboard', ['dashSection' => 'account'])->name('account.dashboard');
