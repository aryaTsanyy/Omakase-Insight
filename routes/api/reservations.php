<?php

/*
| API status kursi dan reservasi (Arya, branch feat/reservasi). Prefix /api otomatis, publik, hanya GET.
| Status kursi tidak mengirim nama tamu atau kode reservasi; data itu hanya di route admin /admin/seats/status.
| Cek reservasi per kode tanpa nama/nomor tamu, dibatasi 30 permintaan per menit agar kode tidak ditebak massal.
*/

use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\SeatStatusController;
use Illuminate\Support\Facades\Route;

Route::get('omakase-sessions/{omakaseSession}/seats', [SeatStatusController::class, 'omakase'])->name('api.seats.omakase');
Route::get('cafe/seats', [SeatStatusController::class, 'cafe'])->name('api.seats.cafe');                     // ?date=&start=&hours=

Route::get('reservations/{reservation:code}', [ReservationController::class, 'show'])
    ->where('reservation', 'OI-[0-9]{4}-[0-9]{2}')
    ->middleware('throttle:30,1')
    ->name('api.reservations.show');
