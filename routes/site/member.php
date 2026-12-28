<?php

use App\Http\Controllers\Site\MemberPassController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('member')
    ->name('site.member.')
    ->controller(MemberPassController::class)
    ->group(function () {
        Route::get('/', 'show')->name('pass');
        Route::get('history', 'history')->name('history');
    });
