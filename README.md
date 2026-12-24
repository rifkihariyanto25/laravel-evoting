# E-Voting Pemilihan Ketua

Sistem informasi berbasis web untuk pemilihan ketua secara elektronik. Aplikasi ini memisahkan hak akses admin dan pemilih dengan peran dan izin.

## Fitur

- Pengelolaan kandidat, pemilih, pengguna, dan peran
- Pemungutan suara oleh pemilih melalui dasbor
- Perhitungan suara setiap kandidat
- Hak akses berbasis peran dan izin

## Teknologi

- Laravel 11
- PHP 8.2
- Spatie Laravel Permission
- SB Admin (Bootstrap)
- MySQL

## Cara Menjalankan

Prasyarat: PHP 8.2 atau lebih baru, Composer, dan Node.js.

```bash
git clone https://github.com/rifkihariyanto25/Evoting-Laravel.git
cd Evoting-Laravel
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Sesuaikan koneksi basis data pada berkas `.env` sebelum menjalankan migrasi.

Akun admin awal dibuat oleh `database/seeders/UserSeeder.php`. Ganti kata sandinya sebelum aplikasi digunakan.
