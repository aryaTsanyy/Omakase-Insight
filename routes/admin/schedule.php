<?php

/*
| Jadwal & Sesi admin (Rafi, branch feat/jadwal). URL /admin/schedule, nama route admin.schedule.*
| Setelah controller dibuat, hapus tanda komentar dan sesuaikan (pola sama dengan routes/admin/menu.php):
|
| use App\Http\Controllers\Admin\CafeHourController;
| use App\Http\Controllers\Admin\OmakaseSessionController;
| use Illuminate\Support\Facades\Route;
|
| Route::middleware(['auth', 'admin', 'pin'])
|     ->prefix('admin')
|     ->name('admin.')
|     ->group(function () {
|         // aksi tambahan (tutup sesi, tutup hari) ditulis di grup yang sama
|         Route::resource('schedule', OmakaseSessionController::class)->except('show');
|         Route::resource('cafe-hours', CafeHourController::class)->except('show');
|     });
*/

declare(strict_types=1);

use App\Http\Controllers\Admin\CafeHourController;
use App\Http\Controllers\Admin\OmakaseSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::post('schedule/close-day', [OmakaseSessionController::class, 'closeDay'])
            ->name('schedule.close-day');

        Route::patch('schedule/{schedule}/toggle', [OmakaseSessionController::class, 'toggle'])
            ->name('schedule.toggle');

        Route::resource('schedule', OmakaseSessionController::class)->except(['show']);

        Route::post('schedule/cafe-hours', [CafeHourController::class, 'store'])
            ->name('schedule.cafe-hours.save');

        Route::post('schedule/cafe-hours/reset-week', [CafeHourController::class, 'resetWeekOverrides'])
            ->name('schedule.cafe-hours.reset-week');
    });
