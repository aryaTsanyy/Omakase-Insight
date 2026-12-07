<?php

/*
| Status kursi untuk Room Map 3D admin (Arya, branch feat/reservasi). URL /admin/seats/status, nama route admin.seats.status.
| Berisi nama depan tamu dan status bayar, jadi hanya untuk admin yang sudah memasukkan PIN.
*/

use App\Http\Controllers\Admin\SeatStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('seats/status', SeatStatusController::class)->name('seats.status');
    });
