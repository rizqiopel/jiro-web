<?php

namespace App\Support\Themes;

use App\Actions\ResolveSiteSettings;
use App\Models\CustomTheme;
use App\Support\Presets\PresetManager;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

/**
 * @phpstan-type ThemeTokens array{
 *     light_bg: string,
 *     light_surface: string,
 *     light_surface_subtle: string,
 *     light_ink: string,
 *     light_muted: string,
 *     light_accent: string,
 *     light_accent_ink: string,
 *     dark_bg: string,
 *     dark_surface: string,
 *     dark_surface_subtle: string,
 *     dark_ink: string,
 *     dark_muted: string,
 *     dark_accent: string,
 *     dark_accent_ink: string,
 *     font_heading: string,
 *     font_body: string,
 *     radius: string,
 *     container_width: string
 * }
 * @phpstan-type ThemeDescriptor array{
 *     id: int|null,
 *     slug: string,
 *     name: string,
 *     description: string,
 *     version: string,
 *     author: string,
 *     source: 'folder'|'custom',
 *     base_theme_slug: string,
 *     supported_presets: list<string>,
 *     default_for_presets: list<string>,
 *     has_custom_views: bool,
 *     css_url: string|null,
 *     tokens: ThemeTokens,
 *     custom_css: string,
 *     is_active: bool
 * }
 */
class ThemeManager
{
    public function __construct(
        private readonly ResolveSiteSettings $siteSettings,
        private readonly PresetManager $presets,
    ) {}

    /** @return ThemeTokens */
    public function defaultTokens(): array
    {
        return [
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
        ];
    }

    /**
     * Discovers all modular folder themes under themes/{slug}/theme.json.
     *
     * @return list<ThemeDescriptor>
     */
    public function folderThemes(?string $activeSlug = null): array
    {
        $root = base_path('themes');
        if (! File::isDirectory($root)) {
            return [];
        }

        $themes = [];
        foreach (File::directories($root) as $dir) {
            $slug = basename($dir);
            if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
                continue;
            }

            $manifestPath = "{$dir}/theme.json";
            if (! File::isFile($manifestPath)) {
                continue;
            }

            $decoded = json_decode((string) File::get($manifestPath), true);
            if (! is_array($decoded)) {
                continue;
            }

            $rawTokens = isset($decoded['tokens']) && is_array($decoded['tokens']) ? $decoded['tokens'] : [];
            $hasCss = File::isFile("{$dir}/theme.css");
            $hasViews = File::isDirectory("{$dir}/views") && count(File::files("{$dir}/views")) > 0;

            $themes[] = [
                'id' => null,
                'slug' => $slug,
                'name' => is_string($decoded['name'] ?? null) ? trim($decoded['name']) : ucfirst($slug),
                'description' => is_string($decoded['description'] ?? null) ? trim($decoded['description']) : '',
                'version' => is_string($decoded['version'] ?? null) ? trim($decoded['version']) : '1.0.0',
                'author' => is_string($decoded['author'] ?? null) ? trim($decoded['author']) : 'Jiro Web',
                'source' => 'folder',
                'base_theme_slug' => $slug,
                'supported_presets' => $this->stringList($decoded['supported_presets'] ?? ['blog', 'madrasah']),
                'default_for_presets' => $this->stringList($decoded['default_for_presets'] ?? []),
                'has_custom_views' => $hasViews,
                'css_url' => $hasCss ? route('public.theme.css', ['slug' => $slug]) : null,
                'tokens' => $this->normalizeTokens($rawTokens),
                'custom_css' => '',
                'is_active' => $activeSlug !== null && $activeSlug === $slug,
            ];
        }

        usort($themes, fn (array $a, array $b): int => strcmp($a['slug'], $b['slug']));

        return $themes;
    }

    /**
     * Returns all folder themes plus custom database themes.
     *
     * @return list<ThemeDescriptor>
     */
    public function all(bool $allowDatabase = true): array
    {
        $activeSlug = $this->activeSlug($allowDatabase);
        $folder = $this->folderThemes($activeSlug);
        $folderMap = [];
        foreach ($folder as $item) {
            $folderMap[$item['slug']] = $item;
        }

        $custom = [];
        if ($allowDatabase) {
            try {
                if (Schema::hasTable('custom_themes')) {
                    foreach (CustomTheme::query()->orderBy('name')->get() as $row) {
                        $baseSlug = array_key_exists($row->base_theme_slug, $folderMap)
                            ? $row->base_theme_slug
                            : 'editorial';
                        $base = $folderMap[$baseSlug] ?? null;

                        $custom[] = [
                            'id' => $row->id,
                            'slug' => $row->slug,
                            'name' => $row->name,
                            'description' => (string) ($row->description ?? ''),
                            'version' => 'custom',
                            'author' => 'Custom Theme',
                            'source' => 'custom',
                            'base_theme_slug' => $baseSlug,
                            'supported_presets' => ['blog', 'madrasah', 'portfolio', 'toko'],
                            'default_for_presets' => [],
                            'has_custom_views' => $base['has_custom_views'] ?? false,
                            'css_url' => $base['css_url'] ?? null,
                            'tokens' => $this->normalizeTokens($row->tokens),
                            'custom_css' => $this->sanitizeCustomCss((string) ($row->custom_css ?? '')),
                            'is_active' => $activeSlug === $row->slug,
                        ];
                    }
                }
            } catch (\Throwable) {
                $custom = [];
            }
        }

        return [...$folder, ...$custom];
    }

    public function defaultSlugForActivePreset(): string
    {
        $presetKey = $this->presets->activeKey();
        foreach ($this->folderThemes() as $theme) {
            if (in_array($presetKey, $theme['default_for_presets'], true)) {
                return $theme['slug'];
            }
        }

        return $presetKey === 'madrasah' ? 'madrasah-nusantara' : 'editorial';
    }

    public function activeSlug(bool $allowDatabase = true): string
    {
        if ($allowDatabase) {
            try {
                $configured = $this->siteSettings->publicCurrent()['active_theme'] ?? null;
                if (is_string($configured) && trim($configured) !== '') {
                    $candidate = trim($configured);
                    if ($this->exists($candidate, true)) {
                        return $candidate;
                    }
                }
            } catch (\Throwable) {
                // Fall back safely to preset default when DB is unavailable
            }
        }

        return $this->defaultSlugForActivePreset();
    }

    public function exists(string $slug, bool $allowDatabase = true): bool
    {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            return false;
        }

        if (File::isFile(base_path("themes/{$slug}/theme.json"))) {
            return true;
        }

        if ($allowDatabase) {
            try {
                if (Schema::hasTable('custom_themes') && CustomTheme::query()->where('slug', $slug)->exists()) {
                    return true;
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * @return array{
     *     slug: string,
     *     name: string,
     *     source: 'folder'|'custom',
     *     base_theme_slug: string,
     *     css_url: string|null,
     *     inline_css: string,
     *     tokens: ThemeTokens
     * }
     */
    public function activeRenderPayload(bool $allowDatabase = true): array
    {
        $all = $this->all($allowDatabase);
        $activeSlug = $this->activeSlug($allowDatabase);

        $selected = null;
        foreach ($all as $item) {
            if ($item['slug'] === $activeSlug) {
                $selected = $item;
                break;
            }
        }

        if ($selected === null) {
            $selected = $all[0] ?? [
                'id' => null,
                'slug' => 'editorial',
                'name' => 'Editorial Klasik',
                'description' => '',
                'version' => '1.0.0',
                'author' => 'Jiro Web',
                'source' => 'folder',
                'base_theme_slug' => 'editorial',
                'supported_presets' => ['blog', 'madrasah'],
                'default_for_presets' => ['blog'],
                'has_custom_views' => false,
                'css_url' => null,
                'tokens' => $this->defaultTokens(),
                'custom_css' => '',
                'is_active' => true,
            ];
        }

        return [
            'slug' => $selected['slug'],
            'name' => $selected['name'],
            'source' => $selected['source'],
            'base_theme_slug' => $selected['base_theme_slug'],
            'css_url' => $selected['css_url'],
            'inline_css' => $this->compileInlineCss($selected['tokens'], $selected['custom_css']),
            'tokens' => $selected['tokens'],
        ];
    }

    /**
     * Resolves a Blade view from the active theme's views/ folder with automatic fallback.
     *
     * @param  array<string, mixed>  $data
     * @param  view-string  $fallbackView
     */
    public function makeView(string $relativeView, array $data, string $fallbackView): ViewContract
    {
        $active = $this->activeRenderPayload(true);
        $baseSlug = $active['base_theme_slug'];
        $cleanRel = trim(str_replace(['..', '\\'], ['', '/'], $relativeView), '/');
        $overridePath = base_path("themes/{$baseSlug}/views/{$cleanRel}.blade.php");

        if (File::isFile($overridePath)) {
            return View::file($overridePath, $data);
        }

        return view($fallbackView, $data);
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return ThemeTokens
     */
    public function normalizeTokens(array $raw): array
    {
        $defaults = $this->defaultTokens();

        $hexKeys = [
            'light_bg',
            'light_surface',
            'light_surface_subtle',
            'light_ink',
            'light_muted',
            'light_accent',
            'light_accent_ink',
            'dark_bg',
            'dark_surface',
            'dark_surface_subtle',
            'dark_ink',
            'dark_muted',
            'dark_accent',
            'dark_accent_ink',
        ];

        $result = $defaults;
        foreach ($hexKeys as $key) {
            $candidate = isset($raw[$key]) && is_string($raw[$key]) ? strtolower(trim($raw[$key])) : '';
            if (preg_match('/^#[0-9a-f]{6}$/', $candidate) === 1) {
                $result[$key] = $candidate;
            }
        }

        $fontHeading = is_string($raw['font_heading'] ?? null) ? $raw['font_heading'] : $defaults['font_heading'];
        $result['font_heading'] = in_array($fontHeading, ['sans', 'serif'], true) ? $fontHeading : 'sans';

        $fontBody = is_string($raw['font_body'] ?? null) ? $raw['font_body'] : $defaults['font_body'];
        $result['font_body'] = in_array($fontBody, ['sans', 'serif'], true) ? $fontBody : 'sans';

        $radius = is_string($raw['radius'] ?? null) ? $raw['radius'] : $defaults['radius'];
        $result['radius'] = in_array($radius, ['sharp', 'balanced', 'soft'], true) ? $radius : 'balanced';

        $width = is_string($raw['container_width'] ?? null) ? $raw['container_width'] : $defaults['container_width'];
        $result['container_width'] = in_array($width, ['reading', 'standard', 'wide'], true) ? $width : 'standard';

        return $result;
    }

    public function sanitizeCustomCss(string $css): string
    {
        $clean = trim($css);
        if ($clean === '') {
            return '';
        }

        $clean = preg_replace('/<\/?style[^>]*>/i', '', $clean) ?? $clean;
        $clean = preg_replace('/@import\b[^;]*;?/i', '', $clean) ?? $clean;
        $clean = preg_replace('/expression\s*\(/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * @param  ThemeTokens  $tokens
     */
    private function compileInlineCss(array $tokens, string $customCss): string
    {
        $sansStack = "'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
        $serifStack = "Georgia, Cambria, 'Times New Roman', Times, serif";

        $headingFont = $tokens['font_heading'] === 'serif' ? $serifStack : $sansStack;
        $bodyFont = $tokens['font_body'] === 'serif' ? $serifStack : $sansStack;

        [$radSm, $radMd, $radLg] = match ($tokens['radius']) {
            'sharp' => ['0.125rem', '0.25rem', '0.375rem'],
            'soft' => ['0.625rem', '0.9375rem', '1.25rem'],
            default => ['0.375rem', '0.625rem', '0.875rem'],
        };

        $containerMax = match ($tokens['container_width']) {
            'reading' => '54rem',
            'wide' => '82rem',
            default => '72rem',
        };

        $lines = [
            ':root, html[data-preset="madrasah"] {',
            "  --pub-font-sans: {$bodyFont};",
            "  --pub-font-heading: {$headingFont};",
            "  --pub-container-max: {$containerMax};",
            "  --pub-bg: {$tokens['light_bg']};",
            "  --pub-surface: {$tokens['light_surface']};",
            "  --pub-surface-subtle: {$tokens['light_surface_subtle']};",
            "  --pub-ink: {$tokens['light_ink']};",
            "  --pub-muted: {$tokens['light_muted']};",
            "  --pub-accent: {$tokens['light_accent']};",
            "  --pub-accent-hover: {$tokens['light_accent']};",
            "  --pub-accent-ink: {$tokens['light_accent_ink']};",
            "  --pub-radius-sm: {$radSm};",
            "  --pub-radius-md: {$radMd};",
            "  --pub-radius-lg: {$radLg};",
            '}',
            'html[data-theme="dark"], html[data-preset="madrasah"][data-theme="dark"] {',
            "  --pub-bg: {$tokens['dark_bg']};",
            "  --pub-surface: {$tokens['dark_surface']};",
            "  --pub-surface-subtle: {$tokens['dark_surface_subtle']};",
            "  --pub-ink: {$tokens['dark_ink']};",
            "  --pub-muted: {$tokens['dark_muted']};",
            "  --pub-accent: {$tokens['dark_accent']};",
            "  --pub-accent-hover: {$tokens['dark_accent']};",
            "  --pub-accent-ink: {$tokens['dark_accent_ink']};",
            '}',
        ];

        $safeCustom = $this->sanitizeCustomCss($customCss);
        if ($safeCustom !== '') {
            $lines[] = $safeCustom;
        }

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($v): string => is_string($v) ? trim($v) : '', $value),
            fn (string $v): bool => $v !== '',
        ));
    }
}
