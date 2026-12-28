<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Akun admin menghasilkan 404. Di sini, bukan di file route, supaya tetap berlaku saat route di-cache.
        Route::bind('member', fn (string $value): User => User::members()->findOrFail($value));
    }
}
