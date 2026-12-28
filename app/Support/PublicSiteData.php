<?php

namespace App\Support;

use App\Actions\ResolveSiteSettings;
use App\Actions\ResolveWorkspaceSettings;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Support\Presets\PresetManager;
use App\Support\Themes\ThemeManager;

class PublicSiteData
{
    public function __construct(
        private readonly ResolveWorkspaceSettings $workspaceSettings,
        private readonly ResolveSiteSettings $siteSettings,
        private readonly PresetManager $presets,
        private readonly ThemeManager $themes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function shared(bool $allowDatabase = true): array
    {
        $ws = $allowDatabase
            ? $this->workspaceSettings->current()
            : $this->workspaceSettings->defaults();

        $siteProfile = $this->siteSettings->publicDefaults();
        if ($allowDatabase) {
            try {
                $siteProfile = $this->siteSettings->publicCurrent();
            } catch (\Throwable) {
                $siteProfile = $this->siteSettings->publicDefaults();
            }
        }

        return [
            'branding' => [
                'name' => $ws['name'] ?? config('app.name', 'Jiro Web'),
                'logo' => $ws['logo'],
                'tagline' => $ws['tagline'] ?? '',
            ],
            'support' => [
                'email' => $ws['support_email'],
                'url' => $ws['support_url'],
                'version' => config('jiro.version', '1.0.0'),
            ],
            'siteProfile' => $siteProfile,
            'preset' => $this->presets->current(),
            'activeTheme' => $this->themes->activeRenderPayload($allowDatabase),
            'locale' => app()->getLocale(),
            'publicMenus' => $allowDatabase ? $this->resolveMenus() : ['header' => [], 'footer' => []],
        ];
    }

    /**
     * @return array{
     *     header: list<array{label: string, url: string, open_in_new_tab: bool, children: list<array{label: string, url: string, open_in_new_tab: bool}>}>,
     *     footer: list<array{label: string, url: string, open_in_new_tab: bool}>
     * }
     */
    private function resolveMenus(): array
    {
        try {
            $menus = Menu::query()
                ->whereIn('location', [Menu::LOCATION_HEADER, Menu::LOCATION_FOOTER])
                ->with([
                    'rootItems' => fn ($q) => $q->where('is_active', true),
                    'rootItems.entry',
                    'rootItems.children' => fn ($q) => $q->where('is_active', true),
                    'rootItems.children.entry',
                ])
                ->get()
                ->keyBy('location');

            $headerMenu = $menus->get(Menu::LOCATION_HEADER);
            $footerMenu = $menus->get(Menu::LOCATION_FOOTER);

            $headerItems = $headerMenu
                ? array_values($headerMenu->rootItems->map(fn (MenuItem $item): array => [
                    'label' => $item->label,
                    'url' => $item->resolvedUrl(),
                    'open_in_new_tab' => $item->open_in_new_tab,
                    'children' => array_values($item->children->map(fn (MenuItem $child): array => [
                        'label' => $child->label,
                        'url' => $child->resolvedUrl(),
                        'open_in_new_tab' => $child->open_in_new_tab,
                    ])->all()),
                ])->all())
                : [];

            $footerItems = $footerMenu
                ? array_values($footerMenu->rootItems->map(fn (MenuItem $item): array => [
                    'label' => $item->label,
                    'url' => $item->resolvedUrl(),
                    'open_in_new_tab' => $item->open_in_new_tab,
                ])->all())
                : [];

            return [
                'header' => $headerItems,
                'footer' => $footerItems,
            ];
        } catch (\Throwable) {
            return ['header' => [], 'footer' => []];
        }
    }
}
