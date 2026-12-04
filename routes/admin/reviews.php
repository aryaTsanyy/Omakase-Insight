<?php

/*
| Ulasan admin (Seyla, branch feat/ulasan). URL /admin/reviews, nama route admin.reviews.*
| Setelah controller dibuat, hapus tanda komentar dan sesuaikan (pola sama dengan routes/admin/menu.php):
|
| use App\Http\Controllers\Admin\ReviewController;
| use Illuminate\Support\Facades\Route;
|
| Route::middleware(['auth', 'admin', 'pin'])
|     ->prefix('admin')
|     ->name('admin.')
|     ->group(function () {
|         // aksi tambahan (setujui, sembunyikan, balas) ditulis di grup yang sama
|         Route::resource('reviews', ReviewController::class)->only(['index', 'update', 'destroy']);
|     });
*/
