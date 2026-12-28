<?php

namespace Database\Seeders\Presets;

use App\Models\Entry;
use App\Models\Menu;
use App\Models\Taxonomy;
use Illuminate\Database\Seeder;

class BlogPresetSeeder extends Seeder
{
    public function run(): void
    {
        $guideCategory = Taxonomy::query()->firstOrCreate(
            ['type' => Taxonomy::TYPE_CATEGORY, 'slug' => 'panduan'],
            ['name' => 'Panduan', 'description' => 'Artikel panduan terstruktur dan referensi praktis.'],
        );

        $seoTag = Taxonomy::query()->firstOrCreate(
            ['type' => Taxonomy::TYPE_TAG, 'slug' => 'seo-aio'],
            ['name' => 'SEO & AIO'],
        );

        $post = Entry::query()->firstOrCreate(
            ['type' => Entry::TYPE_POST, 'slug' => 'panduan-struktur-konten-seo-aio-llmo'],
            [
                'title' => 'Panduan Struktur Konten Ramah SEO, GEO, AIO, dan LLMO',
                'excerpt' => 'Langkah praktis menyusun artikel dengan ringkasan TL;DR, tabel perbandingan, FAQ terstruktur, dan sumber yang dapat diverifikasi.',
                'tldr' => 'Konten yang ramah mesin pencari dan mesin penjawab modern memerlukan judul spesifik, ringkasan langsung di awal, heading terstruktur, data perbandingan dalam tabel, FAQ, serta sitasi resmi.',
                'content_markdown' => "## Mengapa Struktur Konten Penting\n\nMesin pencari dan sistem penjawab berbasis model bahasa membaca hierarki heading, ringkasan pembuka, serta kejelasan entitas sebelum mengutip sebuah halaman.\n\n## Komponen Utama Setiap Artikel\n\n- Ringkasan TL;DR dua sampai tiga kalimat yang langsung menjawab inti pertanyaan pembaca.\n- Isi artikel dengan heading H2 dan H3 yang logis.\n- Tabel perbandingan ketika membandingkan pilihan atau spesifikasi.\n- Daftar FAQ untuk pertanyaan yang sering diajukan.",
                'comparison_table' => [
                    'caption' => 'Perbandingan elemen optimasi pencarian',
                    'headers' => ['Lapisan', 'Fokus Utama', 'Implementasi di Jiro Web'],
                    'rows' => [
                        ['SEO Teknis', 'Indeksasi dan metadata', 'Canonical, OpenGraph, XML Sitemap, robots.txt'],
                        ['AIO & GEO', 'Ringkasan terstruktur', 'Blok TL;DR, Tabel, FAQPage JSON-LD, Sitasi'],
                        ['LLMO', 'Keterbacaan korpus AI', 'Endpoint /llms.txt dan /llms-full.txt'],
                    ],
                ],
                'faqs' => [
                    [
                        'question' => 'Apakah situs publik Jiro Web memakai JavaScript berat untuk merender artikel?',
                        'answer' => 'Tidak. Seluruh halaman publik dirender langsung oleh Laravel Blade di sisi server sehingga cepat diakses dan langsung terbaca oleh crawler.',
                    ],
                    [
                        'question' => 'Bagaimana cara mengajukan indeksasi cepat setelah menerbitkan artikel?',
                        'answer' => 'Jiro Web menyediakan integrasi IndexNow dan Bing Webmaster otomatis saat terbit maupun pengiriman manual dari panel SEO.',
                    ],
                ],
                'status' => Entry::STATUS_PUBLISHED,
                'is_pinned' => true,
                'published_at' => now()->subDays(2),
                'primary_category_id' => $guideCategory->id,
                'meta_title' => 'Panduan Struktur Konten SEO, AIO, dan LLMO',
                'meta_description' => 'Cara menyusun artikel terstruktur menggunakan TL;DR, tabel perbandingan, FAQ, dan endpoint llms.txt.',
            ],
        );

        $post->taxonomies()->syncWithoutDetaching([$guideCategory->id, $seoTag->id]);

        $aboutPage = Entry::query()->firstOrCreate(
            ['type' => Entry::TYPE_PAGE, 'slug' => 'tentang-kami'],
            [
                'title' => 'Tentang Situs Ini',
                'excerpt' => 'Informasi singkat mengenai ruang lingkup publikasi dan kontak redaksi.',
                'content_markdown' => "## Profil Publikasi\n\nHalaman ini adalah halaman contoh bawaan preset blog. Ubah isi halaman ini melalui menu Halaman di panel admin sesuai identitas situs Anda.",
                'page_template' => 'default',
                'status' => Entry::STATUS_PUBLISHED,
                'published_at' => now()->subDays(3),
            ],
        );

        $headerMenu = Menu::query()->firstOrCreate(
            ['location' => Menu::LOCATION_HEADER],
            ['name' => 'Header Navigation'],
        );

        if ($headerMenu->items()->count() === 0) {
            $headerMenu->items()->createMany([
                ['label' => 'Beranda', 'type' => 'custom', 'url' => '/', 'sort_order' => 0, 'is_active' => true],
                ['label' => 'Artikel', 'type' => 'custom', 'url' => '/blog', 'sort_order' => 1, 'is_active' => true],
                ['label' => 'Tentang', 'type' => 'entry', 'entry_id' => $aboutPage->id, 'sort_order' => 2, 'is_active' => true],
            ]);
        }
    }
}
