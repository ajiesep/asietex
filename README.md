# AsieTex - Laravel PostgreSQL CRUD

Starter project untuk aplikasi Laravel dengan fitur:

- Login dengan autentikasi user dan password
- Master data produk
- Master data customer
- Transaksi penjualan dengan detail item

## Struktur Modul

- `login` untuk masuk ke sistem
- `products` untuk CRUD master produk
- `customers` untuk CRUD master customer
- `transactions` untuk transaksi penjualan

## Database

Project ini disiapkan untuk PostgreSQL.

Setelan default ada di `.env.example`:

- `DB_CONNECTION=pgsql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=5432`
- `DB_DATABASE=asietex`
- `DB_USERNAME=postgres`
- `DB_PASSWORD=`

## Akun Demo

Seeder akan membuat akun berikut:

- Email: `admin@asietex.test`
- Password: `password`

## Cara Pakai

1. Install PHP 8.2+ dan Composer.
2. Buat project Laravel 11, lalu salin file-file scaffold ini ke project tersebut.
3. Set database PostgreSQL di file `.env`.
4. Jalankan migrasi dan seeder:

   ```bash
   php artisan migrate --seed
   ```

5. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

## Catatan

Workspace ini saat dibuat tidak memiliki PHP atau Composer, jadi yang saya siapkan adalah scaffold source code project, bukan instalasi Laravel yang sudah terpasang dependency.