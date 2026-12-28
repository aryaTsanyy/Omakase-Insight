<?php

use App\Http\Controllers\Admin\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin/invoices')
    ->name('admin.payments.')
    ->controller(InvoiceController::class)
    ->where(['reservation' => 'OI-[0-9]{4}-[0-9]{2}'])
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{reservation:code}', 'show')->name('show');
        Route::post('{reservation:code}/follow-ups', 'store')->name('follow-ups.store');
    });
