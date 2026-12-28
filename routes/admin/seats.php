<?php

use App\Http\Controllers\Admin\SeatStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('seats/status', SeatStatusController::class)->name('seats.status');
    });
