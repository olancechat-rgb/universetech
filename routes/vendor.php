<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'vendor.dashboard', ['dashSection' => 'vendor'])->name('vendor.dashboard');
