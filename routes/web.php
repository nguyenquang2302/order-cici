<?php

use App\Http\Controllers\SessionAuditController;
use App\Http\Controllers\SessionUpdateTestController;
use App\Http\Controllers\SessionFixtureController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::inertia('dashboard', 'DataNormalization')->name('dashboard');
    Route::get('session-audit', SessionAuditController::class)->name('session-audit.index');
    Route::post('session-audit/run-fixtures', SessionFixtureController::class)->middleware('throttle:2,1')->name('session-audit.run-fixtures');
    Route::post('session-audit/test-update', SessionUpdateTestController::class)->middleware('throttle:2,1')->name('session-audit.test-update');
});

require __DIR__.'/settings.php';
