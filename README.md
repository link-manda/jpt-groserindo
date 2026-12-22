# Sistem Informasi Manajemen Gudang PT. Jaya Pratama Groserindo

Aplikasi web PHP native untuk mengelola master barang, supplier, purchase order, barang masuk, barang keluar, approval Direktur, notifikasi, dan laporan. Proyek ini merupakan proyek tugas akhir.

## Kebutuhan

- PHP **8.3 / 8.4** dengan ekstensi `pdo_mysql`, `zip`, `gd`, `mbstring` (PhpSpreadsheet 1.30.1 yang terkunci di `composer.lock` belum mendukung PHP 8.5+)
- MySQL / MariaDB
- Composer
- Node.js + npm

## Setup

```bash
# 1. Install dependency PHP & JS
composer install
npm install

# 2. Buat database dan import skema + data awal
mysql -u root -e "CREATE DATABASE IF NOT EXISTS db_jpt_grosir CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -u root db_jpt_grosir < db_jpt_grosir.sql
```

Dump `db_jpt_grosir.sql` sudah mencakup seluruh migrasi (`db_migration_satuan.sql`, `db_migration_harga.sql`, `db_migration_roles_supplier.sql`, `db_migration_password_reset.sql`, `db_migration_stok_maksimal.sql`), jadi migrasi tidak perlu dijalankan ulang.

Konfigurasi database ada di `config/database.php` dan dapat dioverride lewat environment variable:

| Variable | Default |
| --- | --- |
| `DB_HOST` | `127.0.0.1` |
| `DB_NAME` | `db_jpt_grosir` |
| `DB_USER` | `root` |
| `DB_PASS` | *(kosong)* |

Contoh untuk kredensial berbeda:

```bash
DB_USER=root DB_PASS=root php -S 127.0.0.1:8000
```

## Menjalankan

```bash
# Gunakan PHP 8.3/8.4 (contoh path Homebrew)
/opt/homebrew/opt/php@8.3/bin/php -S 127.0.0.1:8000
```

Buka http://127.0.0.1:8000/login.php.

### Akun demo

| Username | Password | Email | Role |
| --- | --- | --- | --- |
| `direktur` | `password` | `direktur@jpt-groserindo.local` | Direktur |
| `purchasing` | `password` | `purchasing@jpt-groserindo.local` | Staf Purchasing |
| `gudang` | `password` | `gudang@jpt-groserindo.local` | Staf Gudang |
| `adminit` | *(hash khusus di dump)* | `adminit@jpt-groserindo.local` | Administrator IT |

## Lupa Password (Mailpit)

Halaman login memiliki fitur **Lupa password?** (`forgot_password.php` dan `reset_password.php`). Email tautan reset dikirim lewat SMTP Mailpit dengan konfigurasi default:

| Variable | Default |
| --- | --- |
| `MAIL_HOST` | `127.0.0.1` |
| `MAIL_PORT` | `1025` |
| `MAIL_FROM` | `no-reply@jpt-groserindo.local` |
| `APP_URL` | otomatis dari host request (mis. `http://127.0.0.1:8000`) |

- UI Mailpit: http://127.0.0.1:8025
- Tautan reset berlaku 60 menit, sekali pakai, dan token disimpan dalam bentuk hash SHA-256.
- Maksimal 3 permintaan reset per akun dalam 15 menit.
- Untuk database lama, jalankan migrasi:
  `mysql -u root db_jpt_grosir < db_migration_password_reset.sql`
- Email pengguna dapat diubah Administrator IT di menu **Manajemen Pengguna**.

## Peringatan Stok Melebihi Kapasitas

- Setiap barang memiliki kolom `stok_maksimal` (default `999`) yang dapat diubah pada form Manajemen Barang.
- Jika `stok > stok_maksimal`, dashboard menampilkan kartu **Melebihi Kapasitas** dan tabel daftar barang overstock; daftar barang dan laporan stok juga memberi badge **Overstock**.
- Saat approval Barang Masuk atau simpan barang membuat stok melebihi kapasitas, muncul notifikasi peringatan.
- Untuk database lama, jalankan migrasi:
  `mysql -u root db_jpt_grosir < db_migration_stok_maksimal.sql`
- Seeder data dummy mengatur kapasitas `JB0034` menjadi `800` agar dashboard langsung menampilkan contoh overstock.

## Seeder Data Dummy

Untuk mengisi dashboard dan seluruh halaman laporan dengan data dummy yang konsisten (PO 12 bulan terakhir, penerimaan barang, barang keluar, approval pending, notifikasi, dan stok kritis):

```bash
/opt/homebrew/opt/php@8.3/bin/php seeders/seed_all.php
```

Perintah tersebut aman dijalankan berulang kali: tabel transaksi dikosongkan, stok dikembalikan ke baseline `seeders/barang_stok_awal.json`, lalu seluruh seeder dijalankan ulang dalam satu transaksi.

Modul seeder:

- `seeders/seed_purchase_orders.php` — 45 PO tersebar 12 bulan dengan variasi status approval
- `seeders/seed_barang_masuk.php` — penerimaan barang approved/pending + delivery order + update stok
- `seeders/seed_barang_keluar.php` — pengeluaran barang approved/pending/declined + stok kritis
- `seeders/seed_notifications.php` — notifikasi approval untuk Direktur dan Staf Gudang
- `seeders/seed_all.php` — runner yang menjalankan semuanya berurutan
- `seeders/bootstrap.php` — koneksi PDO dan helper bersama

## Build CSS

`src/output.css` sudah tersedia. Jika mengubah kelas Tailwind, rebuild dengan:

```bash
npm run build:css
```

## Perintah lain

```bash
# Cek sintaks PHP
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
```

## Struktur singkat

- `index.php` — router halaman berbasis `?page=` (allowlist)
- `config/controller.php` — pusat aksi POST/GET mutasi (CRUD, approval, delete)
- `pages/*.php` — tampilan dan query per halaman
- `includes/` — header, sidebar, footer, helper tabel
- `docs/` — dokumentasi DFD Level 0/1 dan ERD
- `db_jpt_grosir.sql` + `db_migration_*.sql` — skema dan data awal
