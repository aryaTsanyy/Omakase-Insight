<?php

/*
| Manajemen User admin (Arya, branch feat/user). Tidak ada register publik: akun member dibuat admin
| dari Data Tamu ("Jadikan member"), lalu member mengatur kata sandi pertama lewat tautan email.
| URL /admin/guests (Data Tamu) dan /admin/members (Kelola Membership), nama route admin.guests.* dan
| admin.members.*. Hanya admin yang sudah memasukkan PIN. {member} hanya cocok dengan akun member (admin = 404).
*/

use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\MemberController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::bind('member', fn (string $value): User => User::members()->findOrFail($value));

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

        Route::controller(MemberController::class)->prefix('members')->name('members.')->group(function () {
            Route::get('/', 'index')->name('index');                              // Kelola membership + tab
            Route::get('{member}', 'show')->name('show');                         // Panel detail member
            Route::patch('{member}', 'update')->name('update');                   // Ubah data + tier
            Route::patch('{member}/active', 'toggleActive')->name('toggle-active'); // Nonaktifkan / aktifkan
            Route::post('{member}/password-link', 'resendLink')->name('resend-link'); // Kirim ulang tautan
            Route::delete('{member}', 'destroy')->name('destroy');                // Hapus akun tanpa ulasan
        });
    });
