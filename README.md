# Omakase Insight

## Akun contoh (dari seeder)

Tidak ada register publik. Setelah `php artisan migrate:fresh --seed`, akun berikut langsung bisa dipakai di http://localhost:8000/login:

| Peran | Email | Kata sandi | Catatan |
| --- | --- | --- | --- |
| Admin (owner) | `admin@omakase.test` | `password` | PIN bawaan `000000` |
| Member | `member@omakase.test` | `password` | Sudah atur kata sandi |
| Member baru | `member.baru@omakase.test` | `password` | Sandi sementara, wajib diganti saat login pertama |

Akun ini hanya untuk lokal/demo. Jangan dipakai di server produksi.

Login admin memakai halaman yang sama dengan member, lalu diminta PIN 6 digit di `/admin/pin`. PIN salah 5 kali membuat admin otomatis keluar dan harus login ulang.

## Pembagian fitur dan file route

Route tiap fitur ada di file sendiri. `routes/web.php` dan `routes/api.php` hanya me-require file itu tanpa membungkusnya, jadi pemilik fitur menulis sendiri prefix, nama route (`admin.`, `site.`, `api.`) dan middleware (`auth`, `admin`, `pin`). Polanya ada di `routes/admin/menu.php`; middleware-nya `EnsureUserIsAdmin` (alias `admin`) dan `EnsurePinVerified` (alias `pin`, kunci sesi `admin_pin_verified_at`).

| Orang | Fitur | Branch | File route |
| --- | --- | --- | --- |
| Rafi | Jadwal & Sesi | `feat/jadwal` | `routes/admin/schedule.php`, `routes/api/schedule.php` |
| Jani | Setlist Menu | `feat/menu` | `routes/admin/menu.php`, `routes/api/menu.php` |
| Seyla | Ulasan | `feat/ulasan` | `routes/admin/reviews.php`, `routes/site/reviews.php`, `routes/api/reviews.php` |
| Arya | User, Reservasi, layout, setup | `main` | `routes/web.php`, `routes/api.php`, `routes/auth.php` |

Contoh yang bisa ditiru: Setlist Menu bagian daftar + tambah (`Admin/MenuItemController`, `MenuItemRequest`, `resources/views/admin/menu/`, `routes/admin/menu.php`, `tests/Feature/MenuItemTest.php`). Sisanya (ubah, hapus, arsip, tampil, halaman homepage, API, tes) dilanjutkan Jani.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
