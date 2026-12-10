<?php

/*
| Wizard reservasi pelanggan (Arya, branch feat/reservasi). URL /reservations, nama route site.reservations.*
| Publik: tamu tanpa akun juga bisa memesan. Halaman yang membuka satu reservasi dijaga ReservationAccess
| (browser pembuatnya, member pemiliknya, atau admin), bukan middleware auth.
| Cek Reservasi (kode + nomor WhatsApp) memberi akses itu ke browser lain; pencarian gagal dibatasi per IP di
| CheckReservationRequest. Pembatalan oleh tamu paling lambat 1 jam sebelum sesi.
*/

use App\Http\Controllers\Site\ReservationCheckController;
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

Route::prefix('reservations')
    ->name('site.reservations.')
    ->controller(ReservationCheckController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('check', 'create')->name('check');                                  // 01 Input
        Route::post('check', 'store')->middleware('throttle:30,1')->name('check.store');
        Route::get('{reservation:code}/manage', 'show')->name('manage');               // 02 Hasil / 04 Dibatalkan
        Route::post('{reservation:code}/cancel', 'cancel')->middleware('throttle:10,1')->name('cancel');
    });
