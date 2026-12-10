<?php

/*
| Reservasi dan Check-in admin (Arya, branch feat/reservasi). URL /admin/reservations dan /admin/check-in,
| nama route admin.reservations.* dan admin.check-in.*. Hanya admin yang sudah memasukkan PIN.
| Reservasi dibuat tamu lewat wizard atau admin (walk-in / telepon); admin juga membaca, menandai lunas, mencatat
| kehadiran, dan membatalkan.
*/

use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\ReservationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::controller(ReservationController::class)->prefix('reservations')->name('reservations.')->group(function () {
            Route::get('/', 'index')->name('index');                                  // Daftar reservasi + filter
            Route::get('create', 'create')->name('create');                           // Form tambah reservasi (walk-in / telepon)
            Route::post('/', 'store')->middleware('throttle:30,1')->name('store');    // Simpan reservasi dari admin
            Route::get('{reservation:code}', 'show')->name('show');                   // Drawer detail
            Route::patch('{reservation:code}', 'update')->name('update');             // Simpan kehadiran
            Route::post('{reservation:code}/settle', 'settle')->name('settle');       // Tandai lunas di tempat
            Route::post('{reservation:code}/cancel', 'cancel')->name('cancel');       // Batalkan reservasi
        });

        Route::controller(CheckInController::class)->prefix('check-in')->name('check-in.')->group(function () {
            Route::get('/', 'index')->name('index');                                  // Cek kode
            Route::post('{reservation:code}', 'store')->name('store');                // Tandai hadir (& lunas)
            Route::delete('{reservation:code}', 'destroy')->name('destroy');          // Batalkan check-in
        });
    });
