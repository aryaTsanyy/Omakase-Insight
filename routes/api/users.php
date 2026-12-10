<?php

/*
| API member (Arya, branch feat/user). Prefix /api otomatis, publik, hanya GET, nama route api.users.*.
| Hanya member aktif dan tanpa data pribadi (nama, email, nomor WhatsApp tidak dikirim).
*/

use App\Http\Controllers\Api\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('members', [MemberController::class, 'index'])->name('api.users.index');

Route::get('members/{memberNumber}', [MemberController::class, 'show'])
    ->where('memberNumber', 'OI-M-[0-9]{4,}')
    ->name('api.users.show');
