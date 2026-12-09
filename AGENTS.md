<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

## Project Memory — Omakase Insight

Sebelum mengerjakan tugas apa pun dalam proyek ini, WAJIB membaca:

1. `docs/memory/PROJECT_MEMORY.md`
2. `docs/project/prd_omakase_insight_revisi.md`
3. `docs/project/erd_database_setup_mysql_omakase_insight_revisi.md`
4. `docs/project/timeline_tubes_omakase_insight_revisi.md`

### Aturan Penggunaan Memory

- Gunakan `docs/memory/PROJECT_MEMORY.md` sebagai konteks utama mengenai identitas proyek, pembagian tugas, tanggung jawab Jani, dan batasan pengerjaan.
- Gunakan dokumen PRD sebagai acuan kebutuhan fitur.
- Gunakan ERD sebagai acuan rancangan database.
- Gunakan timeline sebagai acuan tahapan pengerjaan.
- Periksa source code aktual sebelum menyimpulkan kondisi implementasi.
- Jika ada perbedaan antara dokumentasi dan source code, laporkan terlebih dahulu.
- Perbarui Project Memory apabila ada keputusan teknis atau perubahan tanggung jawab yang penting dan sudah disepakati.
- Jangan mengubah file milik anggota lain tanpa persetujuan.
- Jangan mengarang informasi yang belum diketahui.

Setiap kali memulai sesi kerja baru, baca seluruh dokumen tersebut sebelum memberikan solusi atau mengubah kode.