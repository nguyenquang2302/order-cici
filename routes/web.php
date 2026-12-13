<?php

use App\Http\Controllers\SessionAuditController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::inertia('dashboard', 'DataNormalization')->name('dashboard');
    Route::get('session-audit', SessionAuditController::class)->name('session-audit.index');
});

require __DIR__.'/settings.php';
