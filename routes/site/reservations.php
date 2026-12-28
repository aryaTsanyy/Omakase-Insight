<?php

// Publik. Halaman satu reservasi dijaga ReservationAccess, bukan middleware auth.

use App\Http\Controllers\Site\CafeReservationController;
use App\Http\Controllers\Site\ReservationCheckController;
use App\Http\Controllers\Site\ReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('reservations')
    ->name('site.reservations.')
    ->controller(ReservationController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('/', 'create')->name('create');
        Route::get('omakase/{omakaseSession}', 'seats')->name('seats');
        Route::post('omakase/{omakaseSession}', 'hold')->middleware('throttle:20,1')->name('hold');
        Route::get('{reservation:code}/guest', 'guest')->name('guest');
        Route::put('{reservation:code}/guest', 'saveGuest')->name('guest.update');
        Route::delete('{reservation:code}/hold', 'release')->name('release');
        Route::get('{reservation:code}/payment', 'payment')->name('payment');
        Route::post('{reservation:code}/payment', 'pay')->middleware('throttle:20,1')->name('pay');
        Route::get('{reservation:code}', 'show')->name('show');
    });

Route::prefix('reservations')
    ->name('site.reservations.')
    ->controller(ReservationCheckController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('check', 'create')->name('check');
        Route::post('check', 'store')->middleware('throttle:30,1')->name('check.store');
        Route::get('{reservation:code}/manage', 'show')->name('manage');
        Route::post('{reservation:code}/cancel', 'cancel')->middleware('throttle:10,1')->name('cancel');
    });

Route::prefix('reservations/cafe')
    ->name('site.reservations.cafe')
    ->controller(CafeReservationController::class)
    ->group(function () {
        Route::get('/', 'create');
        Route::get('seats', 'seats')->name('.seats');
        Route::get('details', 'guest')->name('.guest');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('.store');
    });
