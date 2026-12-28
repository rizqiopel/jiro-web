# Jiro Web: Panduan Deploy cPanel & Produksi

Dokumen ini menjelaskan cara menyiapkan paket rilis dan memasang **Jiro Web** di shared hosting cPanel (MySQL / MariaDB) maupun VPS.

## Kebutuhan Server

- PHP 8.3+ dengan ekstensi `pdo_mysql` (atau `pdo_sqlite`), `gd` (dukungan WebP/JPEG/PNG), `mbstring`, `xml`, `simplexml`, `zip`, `openssl`, `fileinfo`.
- Database MySQL 8.0+ atau MariaDB 10.6+ (seluruh kolom indeks/unik telah dibatasi <= 190 karakter agar aman untuk `utf8mb4`).
- Node.js 24+ dan npm hanya dibutuhkan di komputer pengembangan/CI untuk menjalankan `npm run build` sebelum membuat ZIP rilis.

## Membuat Paket Rilis cPanel

Jalankan pengujian penuh terlebih dahulu:

```powershell
composer ci:check
```

Lalu buat paket ZIP rilis di `storage/releases/`:

```powershell
composer release:cpanel
# Jika server shared hosting tidak memiliki CLI composer, sertakan vendor produksi:
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
php scripts/build-cpanel-release.php --include-vendor
```

Skrip secara otomatis menyertakan hasil `public/build`, menyisipkan panduan `DEPLOY-CPANEL.txt`, serta mengecualikan `node_modules`, `.git`, `tests`, `.env`, `public/hot`, `public/uploads`, dan file `*.sqlite`.

## Langkah Pemasangan di cPanel

1. **Upload & Ekstrak:** Unggah arsip ZIP ke folder privat di luar `public_html` (misalnya `/home/USER/jiro-web`) lalu ekstrak.
2. **Konfigurasi Document Root:**
   - **Disarankan:** Arahkan Document Root domain/subdomain langsung ke `/home/USER/jiro-web/public`.
   - **Alternatif Shared Hosting:** Salin isi `public/` ke `public_html/`, lalu ubah path `vendor/autoload.php` dan `bootstrap/app.php` di `public_html/index.php` agar mengarah ke `../jiro-web/...`.
3. **Environment (`.env`):** Salin `.env.example` menjadi `.env`, lalu isi:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.tld`
   - `JIRO_PRESET=blog` atau `JIRO_PRESET=madrasah`
   - `DB_CONNECTION=mysql` (atau `mariadb`) beserta host, nama database, user, dan password MySQL dari cPanel.
   - Konfigurasi SMTP (`MAIL_*`) untuk email verifikasi dan reset password.
   - `SESSION_SECURE_COOKIE=true` saat menggunakan HTTPS.
4. **Migrasi & Admin Pertama:**
   ```bash
   php artisan key:generate --force
   php artisan migrate --force --no-interaction
   php artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction
   php artisan jiro:create-admin
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. **Media Tanpa Symlink:** Media yang diunggah lewat Pustaka Media, foto stok, maupun sampul AI disimpan langsung di `public/uploads` (URL `/uploads/...`), sehingga tetap bekerja meskipun hosting menonaktifkan `symlink()`. Pastikan folder `public/uploads`, `storage/`, dan `bootstrap/cache/` memiliki izin tulis (`0755`).

## Pemeriksaan Pasca-Deploy

- Buka `/up` (health check), `/`, `/blog`, `/robots.txt`, `/sitemap-live.xml`, `/llms.txt`, `/llms-full.txt`.
- Jika `JIRO_PRESET=madrasah`, pastikan `/unit`, `/guru-staf`, `/pengumuman`, `/agenda`, `/ppdb`, `/galeri`, dan `/donasi` tampil normal.
- Masuk ke `/admin/login`, verifikasi unggah gambar/PDF di `/admin/media`, dan uji penyimpanan pengaturan di `/admin/site-settings` serta `/admin/seo`.
