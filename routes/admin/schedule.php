<?php

/*
| Jadwal & Sesi admin (Rafi, branch feat/jadwal). URL /admin/schedule, nama route admin.schedule.*
| Setelah controller dibuat, hapus tanda komentar dan sesuaikan (pola sama dengan routes/admin/menu.php):
|
| use App\Http\Controllers\Admin\CafeHourController;
| use App\Http\Controllers\Admin\OmakaseSessionController;
| use Illuminate\Support\Facades\Route;
|
| Route::middleware(['auth', 'admin', 'pin'])
|     ->prefix('admin')
|     ->name('admin.')
|     ->group(function () {
|         // aksi tambahan (tutup sesi, tutup hari) ditulis di grup yang sama
|         Route::resource('schedule', OmakaseSessionController::class)->except('show');
|         Route::resource('cafe-hours', CafeHourController::class)->except('show');
|     });
*/
