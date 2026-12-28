# Jiro Web: Instalasi & Konfigurasi Lokal

## Prasyarat

- PHP 8.3+ dengan ekstensi `gd`, `mbstring`, `pdo_sqlite`, `pdo_mysql`, `simplexml`, `zip`, `openssl`.
- Composer 2.x dan Node.js 24+ / npm.

## Langkah Cepat

```powershell
composer setup --no-interaction
php artisan jiro:create-admin --verified
php artisan serve --host=127.0.0.1 --port=8000
```

## Berpindah Preset Niche

```powershell
php artisan jiro:preset                # cek preset aktif
php artisan jiro:preset blog --seed    # aktifkan preset blog + konten awal
php artisan jiro:preset madrasah --seed # aktifkan preset madrasah + data contoh
```

## Beralih ke MySQL / MariaDB

Ubah variabel `DB_*` di `.env` (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu jalankan:

```powershell
php artisan migrate --no-interaction
php artisan db:seed --no-interaction
```
