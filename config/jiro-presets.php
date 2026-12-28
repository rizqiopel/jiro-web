<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Active Niche Preset
    |--------------------------------------------------------------------------
    |
    | Controls the active public Blade theme skin, default Organization JSON-LD
    | entity type, and niche-specific modules exposed by Jiro Web.
    | Supported keys: blog, madrasah, portfolio, toko.
    |
    */
    'active' => env('JIRO_PRESET', 'blog'),

    'default' => 'blog',

    'presets' => [
        'blog' => [
            'key' => 'blog',
            'label' => 'Editorial & Blog',
            'description' => 'Publikasi artikel, halaman statis, taksonomi, dan struktur jawaban mesin pencari.',
            'status' => 'supported',
            'theme' => 'blog',
            'organization_schema' => 'Organization',
            'features' => [
                'posts',
                'pages',
                'categories',
                'tags',
                'menus',
                'media',
                'ai_studio',
                'seo',
            ],
        ],
        'madrasah' => [
            'key' => 'madrasah',
            'label' => 'Yayasan & Madrasah',
            'description' => 'Portal lembaga pendidikan dengan unit jenjang, direktori guru, pengumuman PDF, agenda, PPDB, galeri, dan donasi.',
            'status' => 'supported',
            'theme' => 'madrasah',
            'organization_schema' => 'EducationalOrganization',
            'features' => [
                'posts',
                'pages',
                'categories',
                'tags',
                'menus',
                'media',
                'ai_studio',
                'seo',
                'units',
                'staff',
                'announcements',
                'events',
                'admissions',
                'albums',
                'donations',
            ],
        ],
        'portfolio' => [
            'key' => 'portfolio',
            'label' => 'Portofolio & Studi Kasus',
            'description' => 'Arsip karya, studi kasus, dan profil layanan profesional.',
            'status' => 'scaffold',
            'theme' => 'blog',
            'organization_schema' => 'Person',
            'features' => [
                'posts',
                'pages',
                'categories',
                'tags',
                'menus',
                'media',
                'ai_studio',
                'seo',
                'works',
                'services',
            ],
        ],
        'toko' => [
            'key' => 'toko',
            'label' => 'Katalog Toko',
            'description' => 'Katalog produk terstruktur dengan kategori, harga, dan pemesanan langsung.',
            'status' => 'scaffold',
            'theme' => 'blog',
            'organization_schema' => 'Store',
            'features' => [
                'posts',
                'pages',
                'categories',
                'tags',
                'menus',
                'media',
                'ai_studio',
                'seo',
                'products',
                'orders',
            ],
        ],
    ],
];
