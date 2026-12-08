<?php

use App\Http\Controllers\Site\ReviewController;
use Illuminate\Support\Facades\Route;

// Publik: What guests say
Route::get('reviews', [ReviewController::class, 'index'])->name('site.reviews.index');

// Khusus member yang login
Route::middleware('auth')->name('site.')->group(function () {
    Route::get('reviews/create/{reservation}', [ReviewController::class, 'create'])->name('reviews.create');
    Route::get('reviews/thanks', [ReviewController::class, 'thanks'])->name('reviews.thanks');
    Route::post('reviews', [ReviewController::class, 'store'])->name('reviews.store');
});


