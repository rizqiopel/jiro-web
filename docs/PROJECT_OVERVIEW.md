# Jiro Web: Arsitektur & Ruang Lingkup

**Jiro Web** adalah monolit Laravel 13 yang memisahkan permukaan publik dan backoffice secara bersih:

## Dua Permukaan Aplikasi

1. **Publik (Laravel Blade SSR + `resources/css/public.css`)**
   - Tanpa bundle React/Inertia sehingga ringan, langsung terindeks crawler, dan aman di shared hosting.
   - Rute inti: `/`, `/blog`, `/blog/{slug}`, `/kategori/{slug}`, `/tag/{slug}`, `/{slug}`, `/robots.txt`, `/sitemap.xml`, `/sitemap-live.xml`, `/llms.txt`, `/llms-full.txt`, `/{indexNowKey}.txt`.
   - Rute tambahan saat `JIRO_PRESET=madrasah`: `/unit`, `/unit/{slug}`, `/guru-staf`, `/pengumuman`, `/pengumuman/{slug}`, `/agenda`, `/ppdb`, `/galeri`, `/galeri/{slug}`, `/donasi`.
2. **Backoffice (`/admin/*`, Inertia 3 + React 19 + TypeScript + Tailwind 4)**
   - Autentikasi Fortify (login, email verification, TOTP 2FA, manajemen sesi aktif, registrasi publik tertutup).
   - Manajemen konten: `Posts`, `Pages`, `Categories & Tags`, `Media Library` (`public/uploads` + GD WebP + Pexels/Unsplash/Pixabay + AI Cover via `/api/cms/images`), `AI Content Studio`, `Menus`, `SEO & Instant Indexing`, `Public Site Settings`, `Users`, `Roles & Permissions`, `Activity Log`.
   - Grup menu `Yayasan & Madrasah` otomatis aktif di sidebar ketika `JIRO_PRESET=madrasah`.

## Kontrak SEO & LLMO

Model konten utama (`Entry`, `MadrasahUnit`, `MadrasahAnnouncement`, `MadrasahAlbum`, `MadrasahDonationProgram`) mengimplementasikan kontrak [Seoable](file:///H:/01_Projects/01_jiro_web/app/Contracts/Seoable.php) dan [LlmIndexable](file:///H:/01_Projects/01_jiro_web/app/Contracts/LlmIndexable.php) sehingga otomatis terintegrasi ke `<x-seo-head>`, `JsonLdBuilder`, `/sitemap-live.xml`, `/llms.txt`, dan `/llms-full.txt`.
