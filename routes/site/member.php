<?php

/*
| Member Pass (Arya). URL /member, nama route site.member.*. Hanya untuk member yang login; admin diarahkan ke dashboard.
*/

use App\Http\Controllers\Site\MemberPassController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('member')
    ->name('site.member.')
    ->controller(MemberPassController::class)
    ->group(function () {
        Route::get('/', 'show')->name('pass');                // Kartu depan dan belakang
        Route::get('history', 'history')->name('history');    // Riwayat kunjungan lengkap
    });
