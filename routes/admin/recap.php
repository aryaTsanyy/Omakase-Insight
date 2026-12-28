<?php

use App\Http\Controllers\Admin\RecapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('recap', [RecapController::class, 'index'])->name('recap');
        Route::get('recap/export', [RecapController::class, 'export'])->name('recap.export');
    });
