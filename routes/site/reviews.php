<?php

use App\Http\Controllers\Site\ReviewController;
use Illuminate\Support\Facades\Route;

// Publik: What guests say
Route::get('reviews', [ReviewController::class, 'index'])->name('site.reviews.index');

// Khusus member yang login
Route::middleware('auth')->group(function () {
    Route::get('reviews/mine', [ReviewController::class, 'mine'])->name('site.reviews.mine');
    Route::get('reviews/create/{reservation}', [ReviewController::class, 'create'])->name('site.reviews.create');
    Route::get('reviews/thanks', [ReviewController::class, 'thanks'])->name('site.reviews.thanks');
    Route::post('reviews', [ReviewController::class, 'store'])->name('site.reviews.store');
});


