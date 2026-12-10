<?php

/*
| Manajemen User admin (Arya, branch feat/user). Tidak ada register publik: akun member dibuat admin
| dari Data Tamu ("Jadikan member"), lalu member mengatur kata sandi pertama lewat tautan email.
| URL /admin/guests (Data Tamu), nama route admin.guests.*. Hanya admin yang sudah memasukkan PIN.
*/

use App\Http\Controllers\Admin\GuestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::controller(GuestController::class)->prefix('guests')->name('guests.')->group(function () {
            Route::get('/', 'index')->name('index');                              // Data Tamu + filter + cari
            Route::get('{guest}', 'show')->name('show');                          // Panel detail tamu
            Route::patch('{guest}', 'update')->name('update');                    // Ubah catatan
            Route::post('{guest}/member', 'makeMember')->name('make-member');     // Jadikan member
        });
    });
