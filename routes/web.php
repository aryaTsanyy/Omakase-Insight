<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\AdminPinController;
use App\Http\Controllers\Auth\AdminPinResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site\HomeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Tiap fitur punya file route sendiri dan dipanggil lewat require.

Route::get('/', HomeController::class)->name('site.home');
Route::get('/live-room', [HomeController::class, 'live'])->name('site.live');

// Setelah login: admin ke dashboard admin (lewat PIN), member ke Member Pass.
Route::get('/dashboard', function (Request $request) {
    return $request->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('site.member.pass');
})->middleware('auth')->name('dashboard');

// Middleware pin hanya berlaku untuk admin, jadi member tetap langsung masuk.
Route::middleware(['auth', 'pin'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Langkah kedua login admin: PIN 6 digit (belum butuh middleware pin).
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('pin', [AdminPinController::class, 'create'])->name('pin.create');
    Route::post('pin', [AdminPinController::class, 'store'])->middleware('throttle:10,1')->name('pin.store');

    Route::get('pin/forgot', [AdminPinResetController::class, 'show'])->name('pin.forgot');
    Route::post('pin/forgot', [AdminPinResetController::class, 'send'])->middleware('throttle:3,1')->name('pin.send-code');
    Route::post('pin/forgot/verify', [AdminPinResetController::class, 'verify'])->middleware('throttle:10,1')->name('pin.verify-code');
    Route::put('pin/forgot', [AdminPinResetController::class, 'update'])->middleware('throttle:10,1')->name('pin.reset');
});

Route::middleware(['auth', 'admin', 'pin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('pin/change', [AdminPinController::class, 'edit'])->name('pin.edit');
    Route::put('pin', [AdminPinController::class, 'update'])->middleware('throttle:10,1')->name('pin.update');
});

require __DIR__.'/auth.php';

require __DIR__.'/admin/schedule.php'; // Rafi: Jadwal & Sesi
require __DIR__.'/admin/menu.php';     // Jani: Setlist Menu
require __DIR__.'/admin/reviews.php';  // Seyla: Ulasan
require __DIR__.'/site/reviews.php';   // Seyla: Ulasan pelanggan
require __DIR__.'/site/reservations.php';
require __DIR__.'/admin/seats.php';
require __DIR__.'/admin/reservations.php';
require __DIR__.'/admin/users.php';
require __DIR__.'/admin/recap.php';
require __DIR__.'/admin/payments.php';
require __DIR__.'/site/member.php';
