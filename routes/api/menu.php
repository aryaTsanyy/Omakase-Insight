<?php

/*
| API Setlist Menu (Jani, branch feat/menu). Prefix /api otomatis, tanpa middleware.
| Buat dulu Api/MenuController dan MenuItemResource (php artisan make:controller Api/MenuController,
| php artisan make:resource MenuItemResource), lalu aktifkan baris di bawah:
|
| use App\Http\Controllers\Api\MenuController;
| use Illuminate\Support\Facades\Route;
|
| Route::get('menu', [MenuController::class, 'index'])->name('api.menu.index'); // ?category=omakase|everyday
*/
