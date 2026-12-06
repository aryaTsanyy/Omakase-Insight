<?php

use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

// Prefix /api otomatis dari routes/api.php
Route::get('reviews', [ReviewController::class, 'index'])->name('api.reviews.index');


