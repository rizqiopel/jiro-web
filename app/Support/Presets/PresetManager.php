<?php

namespace App\Support\Presets;

use Illuminate\Support\Facades\View;

/**
 * @phpstan-type PresetDefinition array{
 *     key: string,
 *     label: string,
 *     description: string,
 *     status: string,
 *     theme: string,
 *     organization_schema: string,
 *     features: list<string>
 * }
 */
class PresetManager
{
    /**
     * @return array<string, PresetDefinition>
     */
    public function all(): array
    {
        $configured = config('jiro-presets.presets', []);

        if (! is_array($configured)) {
            return [];
        }

        $normalized = [];

        foreach ($configured as $key => $item) {
            if (! is_string($key) || ! is_array($item)) {
                continue;
            }

            $features = [];
            if (isset($item['features']) && is_array($item['features'])) {
                foreach ($item['features'] as $feature) {
                    if (is_string($feature) && $feature !== '') {
                        $features[] = $feature;
                    }
                }
            }

            $normalized[$key] = [
                'key' => is_string($item['key'] ?? null) ? $item['key'] : $key,
                'label' => is_string($item['label'] ?? null) ? $item['label'] : ucfirst($key),
                'description' => is_string($item['description'] ?? null) ? $item['description'] : '',
                'status' => is_string($item['status'] ?? null) ? $item['status'] : 'supported',
                'theme' => is_string($item['theme'] ?? null) ? $item['theme'] : 'blog',
                'organization_schema' => is_string($item['organization_schema'] ?? null)
                    ? $item['organization_schema']
                    : 'Organization',
                'features' => $features,
            ];
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->all());
    }

    public function isValid(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function activeKey(): string
    {
        $all = $this->all();
        $active = config('jiro-presets.active');

        if (is_string($active)) {
            $candidate = strtolower(trim($active));
            if (array_key_exists($candidate, $all)) {
                return $candidate;
            }
        }

        $default = config('jiro-presets.default', 'blog');
        if (is_string($default) && array_key_exists($default, $all)) {
            return $default;
        }

        return array_key_first($all) ?? 'blog';
    }

    /**
     * @return PresetDefinition
     */
    public function current(): array
    {
        $all = $this->all();
        $key = $this->activeKey();

        return $all[$key] ?? [
            'key' => 'blog',
            'label' => 'Editorial & Blog',
            'description' => '',
            'status' => 'supported',
            'theme' => 'blog',
            'organization_schema' => 'Organization',
            'features' => [],
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->current()['features'], true);
    }

    /**
     * @return view-string
     */
    public function homeView(): string
    {
        return match ($this->current()['theme']) {
            'madrasah' => 'public.themes.madrasah.home',
            default => 'public.themes.blog.home',
        };
    }

    /**
     * @return view-string
     */
    public function postIndexView(): string
    {
        return 'public.posts.index';
    }

    /**
     * @return view-string
     */
    public function postShowView(): string
    {
        return 'public.posts.show';
    }

    /**
     * @return view-string
     */
    public function taxonomyShowView(): string
    {
        return 'public.taxonomies.show';
    }

    /**
     * @return view-string
     */
    public function pageShowView(): string
    {
        return 'public.pages.show';
    }

    public function resolveView(string $view): string
    {
        $theme = $this->current()['theme'];
        $candidates = [
            "public.themes.{$theme}.{$view}",
            "public.themes.blog.{$view}",
            "public.{$view}",
        ];

        foreach ($candidates as $candidate) {
            if (View::exists($candidate)) {
                return $candidate;
            }
        }

        return "public.themes.blog.{$view}";
    }
}
