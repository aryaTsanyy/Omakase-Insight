<?php

use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\MemberController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::controller(GuestController::class)->prefix('guests')->name('guests.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{guest}', 'show')->name('show');
            Route::patch('{guest}', 'update')->name('update');
            Route::post('{guest}/member', 'makeMember')->name('make-member');
        });

        Route::controller(MemberController::class)->prefix('members')->name('members.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{member}', 'show')->name('show');
            Route::patch('{member}', 'update')->name('update');
            Route::patch('{member}/active', 'toggleActive')->name('toggle-active');
            Route::post('{member}/temporary-password', 'setTemporaryPassword')->name('temporary-password');
            Route::delete('{member}', 'destroy')->name('destroy');
        });
    });
