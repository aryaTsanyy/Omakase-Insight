<?php

/*
| Setlist Menu admin (Jani, branch feat/menu). URL /admin/menu, nama route admin.menu.*
|
| Contoh dari Arya hanya daftar + tambah (->only). Jani melanjutkan: ganti menjadi
| ->except('show') setelah edit, update, destroy ada di controller, lalu tulis aksi
| tambahan (arsip, tampil) di grup yang sama.
*/

use App\Http\Controllers\Admin\MenuItemController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin', 'pin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('menu', MenuItemController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::post('menu/{menu}/archive', [MenuItemController::class, 'archive'])->name('menu.archive');
        Route::post('menu/{menu}/unarchive', [MenuItemController::class, 'unarchive'])->name('menu.unarchive');
        Route::post('menu/{menu}/toggle-visibility', [MenuItemController::class, 'toggleVisibility'])->name('menu.toggle-visibility');
    });
