<?php

/*
| Invoice dan follow up admin (Arya). URL /admin/invoices, nama route admin.payments.*. Hanya admin yang sudah
| memasukkan PIN. Pelunasan tetap dicatat di Detail Reservasi (admin.reservations.settle).
*/

use App\Http\Controllers\Admin\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin/invoices')
    ->name('admin.payments.')
    ->controller(InvoiceController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('/', 'index')->name('index');                                              // Daftar invoice belum lunas
        Route::get('{reservation:code}', 'show')->name('show');                               // Daftar + panel follow up
        Route::post('{reservation:code}/follow-ups', 'store')->name('follow-ups.store');      // Tandai sudah dihubungi
    });
