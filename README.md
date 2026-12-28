# Jiro Web

**Version:** `v1.0.0`

Starter CMS Laravel 13 ramah cPanel / shared hosting dengan backoffice React Inertia (`/admin/*`) dan tampilan publik 100% server-rendered Laravel Blade yang dioptimalkan untuk **SEO, GEO, AIO, dan LLMO**.

## Fitur Utama

- **Pemisahan Rute Publik & Backoffice (`/admin/*`)**: Seluruh autentikasi Fortify, panel manajemen, dan pengaturan berada di bawah `/admin/*`, sehingga URL publik (`/{slug}`, `/blog`, `/unit`, `/ppdb`, dll.) bebas bentrok.
- **Media Library Ramah Shared Hosting**: Upload gambar (JPG/PNG/WebP/GIF) dengan kompresi otomatis `thumb` & `medium` WebP via PHP GD serta dokumen PDF (untuk surat edaran/brosur). Disimpan langsung di `public/uploads` tanpa bergantung pada fungsi `symlink()`. Dilengkapi _Media Picker Modal_, pencarian foto stok (Pexels / Unsplash / Pixabay), dan pembuatan sampul AI langsung ke `POST /api/cms/images`.
- **Konten Terstruktur (Posts, Pages, Categories/Tags, Menus, Site Settings)**: Editor Markdown dengan blok AIO terstruktur (`TL;DR`, tabel perbandingan, FAQ, dan sumber sitasi), status alur kerja (`draft`, `scheduled`, `published`), menu Header (dengan sub-menu) & Footer, serta profil situs publik.
- **SEO, GEO, AIO, LLMO & Instant Indexing**: `<x-seo-head>` (Canonical, Open Graph, Twitter Card, verifikasi Google/Bing/Yandex, multi-graph JSON-LD `WebSite`, `Organization`/`EducationalOrganization`, `BreadcrumbList`, `BlogPosting`, `FAQPage`), `/robots.txt`, `/sitemap.xml`, `/sitemap-live.xml`, `/llms.txt`, `/llms-full.txt`, Search Console & on-site content opportunities, serta pengiriman otomatis/manual ke **IndexNow** & **Bing Webmaster** (`entry:publish`).
- **AI Content Studio (`/admin/ai-studio`)**: Menyusun draf SEO/AIO terstruktur dari topik, URL referensi, atau RSS/Atom feed menggunakan Google Gemini, OpenAI, atau Anthropic; penyisipan tautan internal otomatis; pencarian foto stok; dan pembuatan gambar sampul AI.
- **Multi-Niche Presets (`JIRO_PRESET`)**: Berpindah skema entitas, modul domain, dan tampilan tema dengan `php artisan jiro:preset {blog|madrasah|portfolio|toko} [--seed]`. Preset **`blog`** dan **`madrasah`** (Unit Pendidikan, Guru & Staf, Pengumuman PDF & Agenda, PPDB + formulir online, Galeri Foto/YouTube, Infaq/Wakaf/Donasi) siap pakai secara penuh.

## Setup Lokal

Salin atau clone repositori ini lalu jalankan:

```powershell
composer setup --no-interaction
```

Perintah ini memasang dependensi Composer dan npm, membuat `.env` serta database SQLite lokal jika belum ada, menjalankan migrasi, menyinkronkan peran/izin dasar, dan membangun aset produksi. Buat akun administrator pertama melalui terminal interaktif:

```powershell
php artisan jiro:create-admin
```

Untuk mengganti preset niche (dan opsional mengisi data contoh awal):

```powershell
php artisan jiro:preset madrasah --seed
# atau
php artisan jiro:preset blog --seed
```

Jalankan server pengembangan lokal:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000/` untuk tampilan publik Blade atau `http://127.0.0.1:8000/admin/login` untuk masuk ke panel admin.

## Verifikasi & Paket Rilis cPanel

Jalankan seluruh gerbang kualitas lokal (formatter/lint, TypeScript, Vitest, Pint, PHPStan Level 7, dan PHPUnit):

```powershell
composer ci:check
```

Bangun arsip ZIP rilis cPanel tanpa `node_modules`, `.git`, `.env` lokal, maupun database SQLite pengembangan:

```powershell
composer release:cpanel
# atau dengan PowerShell:
.\scripts\build-cpanel-release.ps1
```

## Dokumentasi

- [Instalasi dan konfigurasi lokal](docs/SETUP.md)
- [Arsitektur dan ruang lingkup](docs/PROJECT_OVERVIEW.md)
- [Token desain dan rebranding](docs/DESIGN_SYSTEM.md)
- [Menambah atau menghapus modul](docs/ADDING_MODULES.md)
- [Panduan deploy cPanel dan produksi](docs/DEPLOYMENT.md)
- [Provisioning admin dan otorisasi](docs/AUTHORIZATION.md)
