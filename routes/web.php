<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::inertia('dashboard', 'DataNormalization')->name('dashboard');
});

require __DIR__.'/settings.php';
