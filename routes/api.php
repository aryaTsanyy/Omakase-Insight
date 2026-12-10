<?php

/*
|--------------------------------------------------------------------------
| REST API GET (file bersama, hanya Arya yang mengubah)
|--------------------------------------------------------------------------
|
| Semua URL di sini otomatis berawalan /api. File ini hanya me-require file
| API per fitur; nama route api.<fitur>.<aksi> ditulis pemiliknya. Hanya
| method GET, tanpa login, hanya data publik. Respons: {"data": ...};
| data tidak ada: 404 {"message": "Data tidak ditemukan."} (diatur di bootstrap/app.php).
|
*/

require __DIR__.'/api/schedule.php'; // Rafi: Jadwal & Sesi
require __DIR__.'/api/menu.php';     // Jani: Setlist Menu
require __DIR__.'/api/reviews.php';  // Seyla: Ulasan
require __DIR__.'/api/reservations.php'; // Arya: status kursi dan reservasi
require __DIR__.'/api/users.php';        // Arya: member (tanpa data pribadi)
