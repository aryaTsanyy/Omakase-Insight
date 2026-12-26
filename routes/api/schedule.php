<?php

/*
| API Jadwal & Sesi (Rafi, branch feat/jadwal). Prefix /api otomatis, tanpa middleware.
|
| use App\Http\Controllers\Api\ScheduleController;
| use Illuminate\Support\Facades\Route;
|
| Route::get('schedule', [ScheduleController::class, 'index'])->name('api.schedule.index'); // ?from=&to=
*/

declare(strict_types=1);

use App\Http\Controllers\Api\CafeHourController;
use App\Http\Controllers\Api\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('schedule', [ScheduleController::class, 'index'])
    ->name('api.schedule.index');

Route::get('cafe-hours', [CafeHourController::class, 'index'])
    ->name('api.cafe-hours.index');