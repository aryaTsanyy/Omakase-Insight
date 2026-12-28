# Omakase Insight

Omakase Insight adalah website reservasi dan pengelolaan untuk kafe Omakase Insight yang berada di Purwokerto. Tamu bisa memesan kursi sesi Coffee Omakase atau Daily café sendiri dari website, dan pemilik kafe mengelola jadwal, menu, reservasi, member, serta ulasan dari satu dashboard admin.

Proyek ini adalah tugas besar mata kuliah Pengembangan Aplikasi Web, Telkom University.

**Demo:** _tautan menyusul_

<!-- Ganti baris di atas setelah online, contoh: **Demo:** https://nama-proyek.vercel.app -->

## Daftar isi

- [Fitur](#fitur)
- [Tim dan pembagian tugas](#tim-dan-pembagian-tugas)
- [Teknologi](#teknologi)
- [Menjalankan di komputer lokal](#menjalankan-di-komputer-lokal)
- [Menjalankan tes](#menjalankan-tes)
- [REST API](#rest-api)
- [Struktur folder](#struktur-folder)
- [Hosting](#hosting)

## Fitur

Ada dua jenis layanan yang bisa dipesan:

|                 | Coffee Omakase             | Daily café                        |
| --------------- | -------------------------- | --------------------------------- |
| Kursi           | Brewer Bar, B1 sampai B3   | Meja bersama, T1 sampai T5        |
| Waktu           | Mengikuti jadwal sesi      | Bebas di jam buka, 1 sampai 4 jam |
| Pembayaran      | DP 50%, sisanya di tempat  | Bayar di tempat                   |
| Penahanan kursi | 10 menit sampai DP dibayar | Tidak ada, langsung terkonfirmasi |

Pembayaran DP masih berupa simulasi, belum terhubung ke payment gateway.

### Sisi customer

- Homepage berisi jadwal sesi, menu musim ini, ulasan tamu, dan kondisi kursi saat ini.
- Reservasi bertahap: pilih jadwal, pilih kursi di denah 3D, isi data tamu, bayar DP, lalu menerima Session Pass dengan kode reservasi.
- Status kursi di denah diperbarui otomatis. Kursi dikunci saat disimpan, jadi dua tamu tidak bisa mendapat kursi yang sama.
- Cek reservasi memakai kode dan nomor WhatsApp, termasuk pembatalan paling lambat 1 jam sebelum mulai.
- Member Pass dan riwayat kunjungan untuk member yang login.
- Menulis ulasan untuk kunjungan yang sudah dihadiri. Ulasan tampil di website setelah disetujui admin.

### Sisi admin

- Dashboard: ringkasan hari ini, sesi berikutnya, denah kursi, omzet 7 hari terakhir, dan pengingat.
- Reservasi: daftar dan detail, membuat reservasi dari admin, pelunasan, pembatalan, dan check-in tamu.
- Jadwal & Sesi: mengelola sesi Omakase, menutup sesi atau satu hari penuh, serta jam buka café standar dan khusus per tanggal.
- Setlist Menu: mengelola menu, mengarsipkan, dan mengatur menu yang tampil di website.
- Ulasan: menyetujui, menyembunyikan, membalas, dan menghapus ulasan.
- Data tamu dan membership: catatan tamu, menjadikan tamu sebagai member, mengubah, menonaktifkan, dan menghapus akun member.
- Invoice: daftar reservasi yang belum lunas dan catatan follow up lewat WhatsApp.
- Rekap pendapatan per periode dengan ekspor CSV.

### Login dan hak akses

- Tidak ada pendaftaran publik. Akun member dibuat admin untuk tamu yang sudah pernah hadir, lalu member wajib mengganti kata sandi saat login pertama.
- Admin login di halaman yang sama dengan member, lalu memasukkan PIN 6 digit sebelum masuk ke dashboard.
- Halaman admin dijaga middleware `auth`, `admin`, dan `pin`. Input form divalidasi di server.

## Tim dan pembagian tugas

Setiap anggota mengerjakan satu fitur secara utuh: validasi, controller, tampilan, REST API, dan tes.

| Anggota      | Fitur                                                      | File route                                                                                                                                       |
| ------------ | ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Arya (ketua) | Reservasi dan Manajemen User, setup proyek, denah kursi 3D | `routes/site/reservations.php`, `routes/admin/reservations.php`, `routes/admin/users.php`, `routes/api/reservations.php`, `routes/api/users.php` |
| Rafi         | Jadwal & Sesi                                              | `routes/admin/schedule.php`, `routes/api/schedule.php`                                                                                           |
| Jani         | Setlist Menu                                               | `routes/admin/menu.php`, `routes/api/menu.php`                                                                                                   |
| Seyla        | Ulasan                                                     | `routes/site/reviews.php`, `routes/admin/reviews.php`, `routes/api/reviews.php`                                                                  |

Operasi CRUD tiap fitur:

| Fitur          | Create                              | Read                                  | Update                                | Delete                                |
| -------------- | ----------------------------------- | ------------------------------------- | ------------------------------------- | ------------------------------------- |
| Reservasi      | Tamu memesan, atau admin membuatkan | Daftar, detail, cek reservasi         | Status kehadiran, pelunasan, check-in | Pembatalan (data tetap tersimpan)     |
| Manajemen User | Jadikan tamu sebagai member         | Daftar dan detail member              | Ubah data, aktif atau nonaktif        | Hapus akun member                     |
| Jadwal & Sesi  | Tambah sesi                         | Kalender mingguan                     | Ubah, tutup, atau buka sesi           | Hapus sesi yang belum punya reservasi |
| Setlist Menu   | Tambah menu                         | Daftar per kategori dan arsip         | Ubah, arsipkan, tampilkan             | Hapus menu                            |
| Ulasan         | Member menulis ulasan               | Homepage, halaman ulasan, panel admin | Setujui, sembunyikan, balas           | Hapus ulasan                          |

## Teknologi

| Bagian         | Teknologi                                   |
| -------------- | ------------------------------------------- |
| Backend        | PHP 8.4, Laravel 13, Laravel Breeze (Blade) |
| Tampilan       | Blade, Tailwind CSS 3, Alpine.js, Vite      |
| Denah kursi 3D | Three.js                                    |
| Database       | MySQL                                       |
| Tes            | Pest 5                                      |
| Hosting        | Docker (FrankenPHP), Vercel, Railway        |

## Menjalankan di komputer lokal

Yang perlu terpasang:

- PHP 8.4.1 atau lebih baru, dengan ekstensi `pdo_mysql` (dan `pdo_sqlite` untuk menjalankan tes)
- Composer
- Node.js 22.12 atau lebih baru, beserta npm
- MySQL

Langkah pemasangan:

1. Ambil kode dan pasang paketnya.

    ```bash
    git clone https://github.com/aryaTsanyy/Omakase-Insight.git
    cd Omakase-Insight
    composer install
    npm ci
    ```

2. Siapkan file `.env`.

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

3. Buat database kosong bernama `omakase_insight` di MySQL, lalu sesuaikan `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

4. Buat tabel beserta data contoh.

    ```bash
    php artisan migrate --seed
    ```

5. Build CSS dan JavaScript, lalu jalankan server.

    ```bash
    npm run build
    php artisan serve
    ```

Website terbuka di http://localhost:8000 dan halaman login di http://localhost:8000/login.

Akun contoh untuk admin dan member dibuat oleh seeder, lihat `database/seeders`. Akun itu hanya untuk pengembangan lokal.

Saat mengubah tampilan, jalankan `npm run dev` di terminal lain supaya CSS dan JavaScript langsung diperbarui. Untuk mengosongkan database dan mengisinya ulang dengan data contoh, jalankan `php artisan migrate:fresh --seed`.

## Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite di memori, jadi data di MySQL tidak tersentuh. Jalankan `npm run build` lebih dulu karena beberapa tes membuka halaman yang memuat hasil build.

Menjalankan tes satu fitur saja:

```bash
php artisan test --filter=ReservationTest
```

## REST API

Semua endpoint memakai metode `GET`, bisa diakses tanpa login, dan menjawab dalam JSON. Email dan nomor WhatsApp tamu maupun member tidak ikut ditampilkan.

| Endpoint                           | Isi                                                    | Parameter query                        |
| ---------------------------------- | ------------------------------------------------------ | -------------------------------------- |
| `/api/reservations/{kode}`         | Detail satu reservasi, contoh kode `OI-1228-07`        |                                        |
| `/api/omakase-sessions/{id}/seats` | Status kursi satu sesi Omakase                         |                                        |
| `/api/cafe/seats`                  | Status kursi Daily café                                | `date`, `start`, `hours` (wajib)       |
| `/api/members`                     | Daftar member aktif                                    | `tier`                                 |
| `/api/members/{nomor}`             | Detail satu member, contoh nomor `OI-M-0001`           |                                        |
| `/api/schedule`                    | Jadwal sesi Omakase, mulai hari ini bila `from` kosong | `from`, `to`                           |
| `/api/cafe-hours`                  | Jam buka café pada satu tanggal, hari ini bila kosong  | `date`                                 |
| `/api/menu`                        | Menu yang sedang tampil                                | `category` (`omakase` atau `everyday`) |
| `/api/menu/{id}`                   | Detail satu menu                                       |                                        |
| `/api/reviews`                     | Ulasan yang sudah disetujui                            | `rating` (1 sampai 5)                  |

Format tanggal adalah `YYYY-MM-DD` dan jam `HH:MM`. Contoh:

```bash
curl "http://localhost:8000/api/menu?category=omakase"
curl "http://localhost:8000/api/cafe/seats?date=2027-01-04&start=13:00&hours=2"
```

Data yang tidak ditemukan dijawab dengan status 404, dan parameter yang tidak valid dengan status 422.

## Struktur folder

```text
app/
  Http/Controllers/   Controller, dipisah menjadi Admin, Site, Api, dan Auth
  Http/Middleware/    Pemeriksaan admin, PIN, dan kata sandi pertama
  Http/Requests/      Validasi form di server
  Http/Resources/     Format JSON untuk REST API
  Models/             Model Eloquent
  Services/           Logika bersama, misalnya status kursi dan rekap
database/
  migrations/         Struktur tabel
  seeders/            Data contoh
resources/
  views/admin/        Tampilan dashboard admin
  views/site/         Tampilan customer
  js/room-map/        Denah kursi 3D
routes/
  admin/, site/, api/ Route per fitur, dipanggil dari web.php dan api.php
tests/Feature/        Tes per fitur
```

## Hosting

Aplikasi disiapkan untuk berjalan di Vercel memakai Docker, dengan database MySQL di Railway.

- `Dockerfile` membuild CSS dan JavaScript, memasang paket PHP, lalu menjalankan aplikasi dengan FrankenPHP di PHP 8.4.
- `vercel.json` mengarahkan semua permintaan ke container tersebut, dengan region Singapura.
- Isi variabel berikut di pengaturan server, jangan di repository: `APP_KEY`, `DB_CONNECTION=mysql`, dan `DB_URL` (alamat koneksi MySQL dari Railway).
- Tabel dibuat dari komputer lokal dengan menjalankan `php artisan migrate` yang diarahkan ke database Railway.

Setelah online, ganti kata sandi dan PIN semua akun contoh sebelum membagikan alamat website.
