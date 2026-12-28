# Jiro Web: Menambah Modul atau Preset Baru

## Menambah Modul Niche Baru

1. Daftarkan kunci fitur di `config/jiro-presets.php` pada preset target (`portfolio`, `toko`, atau preset baru).
2. Buat migrasi dengan panjang kolom unik/indeks <= 190 karakter agar aman di SQLite dan MySQL/MariaDB `utf8mb4`.
3. Implementasikan kontrak `App\Contracts\Seoable` dan `App\Contracts\LlmIndexable` pada model yang memiliki halaman publik agar otomatis masuk ke JSON-LD, `/sitemap-live.xml`, dan `/llms.txt`.
4. Lindungi rute admin dan publik dengan middleware `preset.feature:<nama_fitur>` agar rute tidak bocor ke preset lain.
5. Regenerasi helper rute TypeScript menggunakan `php artisan wayfinder:generate` dan daftarkan navigasi kondisional di `resources/js/lib/navigation.ts` serta `resources/js/components/app-sidebar.tsx`.
6. Tambahkan tes fitur PHPUnit dan jalankan `composer ci:check`.
