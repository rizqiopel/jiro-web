# Jiro Web: Provisioning Admin & Otorisasi

Registrasi publik ditutup secara bawaan dan tidak ada akun demo yang dibuat saat setup.

## Membuat Akun Admin

Jalankan perintah interaktif:

```powershell
php artisan jiro:create-admin
```

Tambahkan `--verified` hanya di lingkungan pengembangan lokal setelah memverifikasi kepemilikan email.

## Peran & Izin Bawaan (`config/jiro.php`)

Seluruh izin disinkronkan melalui `RolesAndPermissionsSeeder` (24 izin unik, 38 relasi peran):

- **Admin (24 izin)**: akses penuh atas Dashboard, Konten (`entries.*`, `entry:publish`, `taxonomies.manage`), Media (`media.*`), AI Content Studio (`ai.generate`), Menu (`menus.manage`), SEO & Indexing (`seo.manage`), Modul Madrasah (`madrasah.manage`), Pengaturan Situs & Aplikasi, Pengguna, Peran, dan Log Aktivitas.
- **Editor (11 izin)**: Dashboard, membaca/membuat/mengubah/menerbitkan konten (`entries.view/create/update`, `entry:publish`), taksonomi, unggah media, AI Content Studio (`ai.generate`), SEO (`seo.manage`), dan Modul Madrasah (`madrasah.manage`).
- **Viewer (3 izin)**: akses baca-saja untuk Dashboard, daftar konten, dan pustaka media.

Pengiriman URL manual ke IndexNow & Bing Webmaster di `/admin/seo` secara khusus memeriksa izin `entry:publish`.
