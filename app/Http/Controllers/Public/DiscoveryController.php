<?php

namespace App\Http\Controllers\Public;

use App\Actions\ResolveSiteSettings;
use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahDonationProgram;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\Taxonomy;
use App\Support\Presets\PresetManager;
use App\Support\PublicSiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class DiscoveryController extends Controller
{
    /** @var list<string> */
    private const AI_USER_AGENTS = [
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-Web',
        'PerplexityBot',
        'Google-Extended',
        'Applebot-Extended',
        'CCBot',
    ];

    public function robots(ResolveSiteSettings $siteSettings): Response
    {
        $public = $siteSettings->publicCurrent();
        $allowAi = ($public['allow_ai_crawlers'] ?? '1') !== '0';

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin/',
            'Disallow: /api/',
            '',
        ];

        foreach (self::AI_USER_AGENTS as $bot) {
            $lines[] = "User-agent: {$bot}";
            if ($allowAi) {
                $lines[] = 'Allow: /';
                $lines[] = 'Disallow: /admin/';
                $lines[] = 'Disallow: /api/';
            } else {
                $lines[] = 'Disallow: /';
            }
            $lines[] = '';
        }

        $lines[] = 'Sitemap: '.route('public.sitemap.live');
        $lines[] = 'Sitemap: '.route('public.sitemap');
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(PresetManager $presets): Response
    {
        $entries = Entry::query()
            ->publiclyVisible()
            ->where('noindex', false)
            ->orderByDesc('updated_at')
            ->get();

        $taxonomies = Taxonomy::query()
            ->where(function (Builder $query): void {
                $query->whereExists(function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('entries')
                        ->whereColumn('entries.primary_category_id', 'taxonomies.id')
                        ->where('entries.noindex', false);
                })->orWhereHas('entries', function ($q): void {
                    $q->where('entries.noindex', false)->publiclyVisible();
                });
            })
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $latestTimestamp = $entries->first()?->updated_at?->toAtomString() ?? now()->toAtomString();

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $latestTimestamp,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('public.posts.index'),
                'lastmod' => $latestTimestamp,
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
        ];

        foreach ($entries as $entry) {
            $urls[] = [
                'loc' => $entry->seoCanonicalUrl(),
                'lastmod' => ($entry->updated_at ?? $entry->published_at ?? now())->toAtomString(),
                'changefreq' => $entry->type === Entry::TYPE_POST ? 'weekly' : 'monthly',
                'priority' => $entry->type === Entry::TYPE_PAGE ? '0.8' : '0.7',
            ];
        }

        foreach ($taxonomies as $taxonomy) {
            $urls[] = [
                'loc' => $taxonomy->publicUrl(),
                'lastmod' => ($taxonomy->updated_at ?? now())->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ];
        }

        if ($presets->hasFeature('units')) {
            foreach ([
                route('public.madrasah.units.index'),
                route('public.madrasah.staff.index'),
                route('public.madrasah.announcements.index'),
                route('public.madrasah.events.index'),
                route('public.madrasah.admissions.index'),
                route('public.madrasah.albums.index'),
                route('public.madrasah.donations.index'),
            ] as $hubUrl) {
                $urls[] = [
                    'loc' => $hubUrl,
                    'lastmod' => $latestTimestamp,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }

            foreach (MadrasahUnit::query()->where('is_active', true)->orderBy('sort_order')->get() as $unit) {
                $urls[] = [
                    'loc' => $unit->seoCanonicalUrl(),
                    'lastmod' => ($unit->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.8',
                ];
            }

            foreach (MadrasahAnnouncement::query()->published()->orderByDesc('published_at')->limit(100)->get() as $ann) {
                $urls[] = [
                    'loc' => $ann->seoCanonicalUrl(),
                    'lastmod' => ($ann->updated_at ?? $ann->published_at ?? now())->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }

            foreach (MadrasahAlbum::query()->where('is_published', true)->orderByDesc('event_date')->limit(100)->get() as $album) {
                $urls[] = [
                    'loc' => $album->seoCanonicalUrl(),
                    'lastmod' => ($album->updated_at ?? now())->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.6',
                ];
            }
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $item) {
            $loc = htmlspecialchars($item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lastmod = htmlspecialchars($item['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml[] = '  <url>';
            $xml[] = "    <loc>{$loc}</loc>";
            $xml[] = "    <lastmod>{$lastmod}</lastmod>";
            $xml[] = "    <changefreq>{$item['changefreq']}</changefreq>";
            $xml[] = "    <priority>{$item['priority']}</priority>";
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function llmsIndex(PublicSiteData $siteData, PresetManager $presets): Response
    {
        $shared = $siteData->shared();
        /** @var array{name: string, tagline: string} $branding */
        $branding = $shared['branding'];
        /** @var array<string, string|null> $siteProfile */
        $siteProfile = $shared['siteProfile'];

        $brandName = $branding['name'];
        $summary = ! empty($siteProfile['site_description'])
            ? $siteProfile['site_description']
            : (! empty($branding['tagline']) ? __($branding['tagline']) : $brandName);

        $pages = Entry::query()
            ->where('type', Entry::TYPE_PAGE)
            ->where('noindex', false)
            ->publiclyVisible()
            ->orderBy('title')
            ->get();

        $posts = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->where('noindex', false)
            ->publiclyVisible()
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(100)
            ->get();

        $lines = [
            "# {$brandName}",
            '',
            "> {$summary}",
            '',
            '## Full Corpus',
            '',
            '- [Complete Markdown Corpus]('.route('public.llms.full').'): Full structured text, tables, FAQs, and citations for all public pages and articles.',
            '- [Live XML Sitemap]('.route('public.sitemap.live').'): Canonical URL index with modification timestamps.',
        ];

        if ($pages->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Pages';
            $lines[] = '';
            foreach ($pages as $page) {
                $desc = $page->llmSummary();
                $suffix = $desc !== '' ? ": {$desc}" : '';
                $lines[] = "- [{$page->llmTitle()}]({$page->llmUrl()}){$suffix}";
            }
        }

        if ($posts->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Articles';
            $lines[] = '';
            foreach ($posts as $post) {
                $desc = $post->llmSummary();
                $suffix = $desc !== '' ? ": {$desc}" : '';
                $lines[] = "- [{$post->llmTitle()}]({$post->llmUrl()}){$suffix}";
            }
        }

        if ($presets->hasFeature('units')) {
            $units = MadrasahUnit::query()->where('is_active', true)->orderBy('sort_order')->get();
            if ($units->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## Educational Units';
                $lines[] = '';
                foreach ($units as $unit) {
                    $lines[] = "- [{$unit->llmTitle()}]({$unit->llmUrl()}): {$unit->llmSummary()}";
                }
            }

            $announcements = MadrasahAnnouncement::query()->published()->orderByDesc('is_pinned')->orderByDesc('published_at')->limit(30)->get();
            if ($announcements->isNotEmpty()) {
                $lines[] = '';
                $lines[] = '## Official Announcements';
                $lines[] = '';
                foreach ($announcements as $ann) {
                    $lines[] = "- [{$ann->llmTitle()}]({$ann->llmUrl()}): {$ann->llmSummary()}";
                }
            }

            $lines[] = '';
            $lines[] = '## Institution Portals';
            $lines[] = '';
            $lines[] = '- [PPDB Admissions]('.route('public.madrasah.admissions.index').'): Student admission status, flow, requirements, and contact.';
            $lines[] = '- [Leaders, Teachers & Staff]('.route('public.madrasah.staff.index').'): Institutional directory.';
            $lines[] = '- [Academic Agenda]('.route('public.madrasah.events.index').'): Academic calendar and upcoming events.';
            $lines[] = '- [Activity Gallery]('.route('public.madrasah.albums.index').'): Photo albums and official video embeds.';
            $lines[] = '- [Infaq, Wakaf & Donations]('.route('public.madrasah.donations.index').'): Official foundation donation programs.';
        }

        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function llmsFull(PublicSiteData $siteData, PresetManager $presets): Response
    {
        $shared = $siteData->shared();
        /** @var array{name: string, tagline: string} $branding */
        $branding = $shared['branding'];
        /** @var array<string, string|null> $siteProfile */
        $siteProfile = $shared['siteProfile'];

        $brandName = $branding['name'];
        $summary = ! empty($siteProfile['site_description'])
            ? $siteProfile['site_description']
            : (! empty($branding['tagline']) ? __($branding['tagline']) : $brandName);

        $entries = Entry::query()
            ->where('noindex', false)
            ->publiclyVisible()
            ->with(['author:id,name', 'primaryCategory:id,name,slug'])
            ->orderBy('type')
            ->orderByDesc('published_at')
            ->limit(200)
            ->get();

        $sections = [
            "# {$brandName}",
            '',
            "> {$summary}",
            '',
            'Canonical Home: '.route('home'),
        ];

        if (! empty($siteProfile['public_email'])) {
            $sections[] = 'Contact Email: '.$siteProfile['public_email'];
        }
        if (! empty($siteProfile['address'])) {
            $sections[] = 'Address: '.$siteProfile['address'];
        }

        foreach ($entries as $entry) {
            $sections[] = '';
            $sections[] = '---';
            $sections[] = '';
            $sections[] = "# {$entry->llmTitle()}";
            $sections[] = 'URL: '.$entry->llmUrl();
            $sections[] = 'Type: '.$entry->type;
            if ($entry->published_at !== null) {
                $sections[] = 'Published: '.$entry->published_at->toAtomString();
            }
            if ($entry->primaryCategory !== null) {
                $sections[] = 'Category: '.$entry->primaryCategory->name;
            }
            $sections[] = '';
            $sections[] = $entry->llmMarkdownBody();
        }

        if ($presets->hasFeature('units')) {
            foreach (MadrasahUnit::query()->where('is_active', true)->orderBy('sort_order')->get() as $unit) {
                $sections[] = '';
                $sections[] = '---';
                $sections[] = '';
                $sections[] = "# {$unit->llmTitle()}";
                $sections[] = 'URL: '.$unit->llmUrl();
                $sections[] = 'Type: madrasah_unit';
                $sections[] = '';
                $sections[] = $unit->llmMarkdownBody();
            }

            foreach (MadrasahAnnouncement::query()->published()->with('attachmentMedia')->orderByDesc('published_at')->limit(50)->get() as $ann) {
                $sections[] = '';
                $sections[] = '---';
                $sections[] = '';
                $sections[] = "# {$ann->llmTitle()}";
                $sections[] = 'URL: '.$ann->llmUrl();
                $sections[] = 'Type: madrasah_announcement';
                $sections[] = '';
                $sections[] = $ann->llmMarkdownBody();
            }

            foreach (MadrasahDonationProgram::query()->where('is_active', true)->orderBy('sort_order')->get() as $prog) {
                $sections[] = '';
                $sections[] = '---';
                $sections[] = '';
                $sections[] = "# {$prog->llmTitle()}";
                $sections[] = 'URL: '.$prog->llmUrl();
                $sections[] = 'Type: madrasah_donation';
                $sections[] = '';
                $sections[] = $prog->llmMarkdownBody();
            }
        }

        $sections[] = '';

        return response(implode("\n", $sections), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function indexNowVerification(string $key, ResolveSiteSettings $siteSettings): Response
    {
        $configuredKey = $siteSettings->credential('indexnow_key');

        abort_unless(
            $configuredKey !== null && hash_equals($configuredKey, $key),
            404,
        );

        return response($configuredKey, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function manifest(PublicSiteData $siteData): Response
    {
        $shared = $siteData->shared();
        /** @var array{name: string, logo?: string|null, tagline?: string} $branding */
        $branding = $shared['branding'];
        /** @var array{tokens?: array{light_accent?: string, light_bg?: string}} $activeTheme */
        $activeTheme = $shared['activeTheme'] ?? [];
        /** @var array<string, string|null> $siteProfile */
        $siteProfile = $shared['siteProfile'];

        $name = $branding['name'];
        $description = ! empty($siteProfile['site_description'])
            ? $siteProfile['site_description']
            : (! empty($branding['tagline']) ? __($branding['tagline']) : $name);

        $payload = [
            'name' => $name,
            'short_name' => Str::limit($name, 20, ''),
            'description' => $description,
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => $activeTheme['tokens']['light_bg'] ?? '#f8fafc',
            'theme_color' => $activeTheme['tokens']['light_accent'] ?? '#0f766e',
            'icons' => [
                [
                    'src' => ! empty($branding['logo']) ? $branding['logo'] : '/jiro-icon.svg',
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
            ],
        ];

        return response(
            (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            200,
            ['Content-Type' => 'application/manifest+json; charset=UTF-8'],
        );
    }
}
