<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeThemeCommand extends Command
{
    protected $signature = 'jiro:make-theme
        {slug : URL-friendly folder slug for the new theme (e.g. nusantara-modern)}
        {--name= : Display name of the theme}
        {--description= : Short description of the theme}
        {--author=Custom Author : Author name}';

    protected $description = 'Scaffold a new modular Blade/CSS theme folder under themes/{slug}.';

    public function handle(): int
    {
        $rawSlug = (string) $this->argument('slug');
        $slug = Str::slug($rawSlug);

        if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            $this->error('Theme slug must contain only lowercase letters, numbers, and hyphens.');

            return self::FAILURE;
        }

        $themeDir = base_path("themes/{$slug}");
        if (File::exists($themeDir)) {
            $this->error("Theme directory already exists at themes/{$slug}.");

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: Str::headline($slug)));
        $description = trim((string) ($this->option('description') ?: "Tema kustom {$name} untuk Jiro Web."));
        $author = trim((string) ($this->option('author') ?: 'Custom Author'));

        File::makeDirectory("{$themeDir}/views", 0755, true);

        $manifest = [
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'version' => '1.0.0',
            'author' => $author,
            'supported_presets' => ['blog', 'madrasah', 'portfolio', 'toko'],
            'default_for_presets' => [],
            'tokens' => [
                'light_bg' => '#f8fafc',
                'light_surface' => '#ffffff',
                'light_surface_subtle' => '#f1f5f9',
                'light_ink' => '#0f172a',
                'light_muted' => '#475569',
                'light_accent' => '#0f766e',
                'light_accent_ink' => '#ffffff',
                'dark_bg' => '#0d131a',
                'dark_surface' => '#151e28',
                'dark_surface_subtle' => '#1c2734',
                'dark_ink' => '#f1f5f9',
                'dark_muted' => '#94a3b8',
                'dark_accent' => '#2dd4bf',
                'dark_accent_ink' => '#06221e',
                'font_heading' => 'sans',
                'font_body' => 'sans',
                'radius' => 'balanced',
                'container_width' => 'standard',
            ],
        ];

        File::put(
            "{$themeDir}/theme.json",
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
        );

        File::put(
            "{$themeDir}/theme.css",
            "/* {$name} custom stylesheet */\nhtml[data-jiro-theme='{$slug}'] .pub-masthead {\n    border-top-width: 2px;\n}\n",
        );

        $this->info("Created modular theme [{$slug}] at themes/{$slug}.");
        $this->line("Edit themes/{$slug}/theme.json, themes/{$slug}/theme.css, or add Blade overrides in themes/{$slug}/views/.");
        $this->line('Activate it from /admin/themes.');

        return self::SUCCESS;
    }
}
