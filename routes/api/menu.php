<?php

use App\Http\Controllers\Api\MenuController;
use Illuminate\Support\Facades\Route;

Route::get('menu', [MenuController::class, 'index'])->name('api.menu.index');
Route::get('menu/{menu}', [MenuController::class, 'show'])->name('api.menu.show');
