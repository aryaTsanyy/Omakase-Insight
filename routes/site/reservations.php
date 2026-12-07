<?php

/*
| Wizard reservasi pelanggan (Arya, branch feat/reservasi). URL /reservations, nama route site.reservations.*
| Publik: tamu tanpa akun juga bisa memesan. Halaman yang membuka satu reservasi dijaga ReservationAccess
| (browser pembuatnya, member pemiliknya, atau admin), bukan middleware auth.
*/

use App\Http\Controllers\Site\ReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('reservations')
    ->name('site.reservations.')
    ->controller(ReservationController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('/', 'create')->name('create');                                   // 01 Visit & Schedule
        Route::get('omakase/{omakaseSession}', 'seats')->name('seats');              // 02 Take a seat
        Route::post('omakase/{omakaseSession}', 'hold')->middleware('throttle:20,1')->name('hold');
        Route::get('{reservation:code}/guest', 'guest')->name('guest');              // 03 Guest Form
        Route::put('{reservation:code}/guest', 'saveGuest')->name('guest.update');
        Route::delete('{reservation:code}/hold', 'release')->name('release');        // tombol Kembali
        Route::get('{reservation:code}/payment', 'payment')->name('payment');         // 04 Payment
        Route::post('{reservation:code}/payment', 'pay')->middleware('throttle:20,1')->name('pay');
        Route::get('{reservation:code}', 'show')->name('show');                      // Session Pass
    });
