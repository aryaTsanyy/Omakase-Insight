<?php

use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\ReservationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::controller(ReservationController::class)->prefix('reservations')->name('reservations.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
            Route::get('{reservation:code}', 'show')->name('show');
            Route::patch('{reservation:code}', 'update')->name('update');
            Route::post('{reservation:code}/settle', 'settle')->name('settle');
            Route::post('{reservation:code}/cancel', 'cancel')->name('cancel');
        });

        Route::controller(CheckInController::class)->prefix('check-in')->name('check-in.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('{reservation:code}', 'store')->name('store');
            Route::delete('{reservation:code}', 'destroy')->name('destroy');
        });
    });
