<?php

namespace Tests\Feature;

use App\Actions\ResolveSiteSettings;
use App\Models\Entry;
use App\Models\SeoSubmission;
use App\Models\SiteSetting;
use App\Models\Taxonomy;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SeoDiscoveryAndIndexingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_public_pages_render_canonical_og_twitter_and_escaped_multi_graph_json_ld(): void
    {
        config(['jiro-presets.active' => 'madrasah']);

        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'public_values' => [
                    'gsc_verification_code' => 'gsc-verify-123',
                    'bing_verification_code' => 'bing-verify-456',
                    'yandex_verification_code' => 'yandex-verify-789',
                    'social_instagram' => 'https://instagram.com/madrasah_contoh',
                ],
                'revision' => 1,
            ],
        );

        $author = User::factory()->create(['name' => 'Ustadz Ahmad']);
        $cat = Taxonomy::factory()->create(['type' => 'category', 'name' => 'Akademik', 'slug' => 'akademik']);
        $tag = Taxonomy::factory()->tag()->create(['name' => 'Kurikulum', 'slug' => 'kurikulum']);

        $post = Entry::factory()->create([
            'author_id' => $author->id,
            'primary_category_id' => $cat->id,
            'title' => 'Panduan Kurikulum Madrasah',
            'slug' => 'panduan-kurikulum-madrasah',
            'tldr' => 'Ringkasan kurikulum terpadu tahun ajaran aktif.',
            'faqs' => [
                [
                    'question' => 'Bagaimana jadwal pelajaran?</script>',
                    'answer' => 'Dimulai pukul 07.00 WIB setiap Senin sampai Sabtu.',
                ],
            ],
            'sources' => [
                [
                    'title' => 'Kemenag RI',
                    'url' => 'https://kemenag.go.id',
                ],
            ],
            'schema_type' => 'CreativeWork',
            'status' => Entry::STATUS_PUBLISHED,
        ]);
        $post->taxonomies()->sync([$cat->id, $tag->id]);

        $response = $this->get(route('public.posts.show', $post->slug));
        $response->assertOk()
            ->assertSee('rel="canonical" href="'.$post->publicUrl().'"', false)
            ->assertSee('name="google-site-verification" content="gsc-verify-123"', false)
            ->assertSee('name="msvalidate.01" content="bing-verify-456"', false)
            ->assertSee('name="yandex-verification" content="yandex-verify-789"', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('name="twitter:card"', false);

        $html = $response->getContent();
        $this->assertIsString($html);
        $this->assertStringNotContainsString('Bagaimana jadwal pelajaran?</script>', $html);

        preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? '');

        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $this->assertSame('https://schema.org', $decoded['@context']);

        $types = array_map(fn (array $node): string => (string) $node['@type'], $decoded['@graph']);
        $this->assertContains('EducationalOrganization', $types);
        $this->assertContains('WebSite', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('CreativeWork', $types);
        $this->assertContains('FAQPage', $types);
    }

    public function test_robots_sitemaps_llms_txt_llms_full_txt_and_indexnow_key_endpoints(): void
    {
        $visiblePost = Entry::factory()->create([
            'title' => 'Artikel Publik AIO',
            'slug' => 'artikel-publik-aio',
            'tldr' => 'Intisari artikel untuk mesin penjawab.',
            'comparison_table' => [
                'headers' => ['Fitur', 'Status'],
                'rows' => [['LLMO', 'Aktif']],
            ],
            'faqs' => [
                ['question' => 'Apa itu llms.txt?', 'answer' => 'Indeks Markdown terstruktur untuk LLM.'],
            ],
            'status' => Entry::STATUS_PUBLISHED,
            'noindex' => false,
        ]);

        $hiddenNoindex = Entry::factory()->create([
            'title' => 'Halaman Rahasia Noindex',
            'slug' => 'rahasia-noindex',
            'status' => Entry::STATUS_PUBLISHED,
            'noindex' => true,
        ]);

        $draftPost = Entry::factory()->draft()->create([
            'title' => 'Draf Belum Terbit',
            'slug' => 'draf-belum-terbit',
        ]);

        // Default /robots.txt welcomes AI crawlers
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: GPTBot\nAllow: /")
            ->assertSee("User-agent: ClaudeBot\nAllow: /")
            ->assertSee("User-agent: PerplexityBot\nAllow: /")
            ->assertSee('Disallow: /admin/')
            ->assertSee('/sitemap-live.xml');

        // Disable AI crawlers via SEO settings
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->put(route('seo.settings.update'), [
            'revision' => 0,
            'allow_ai_crawlers' => false,
            'auto_ping_on_publish' => true,
            'generate_indexnow_key' => true,
        ])->assertRedirect(route('seo.index'));

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee("User-agent: GPTBot\nDisallow: /");

        // IndexNow generated key verification endpoint
        $generatedKey = app(ResolveSiteSettings::class)->credential('indexnow_key');
        $this->assertNotNull($generatedKey);
        $this->get("/{$generatedKey}.txt")
            ->assertOk()
            ->assertSee($generatedKey);
        $this->get('/00000000000000000000000000000000.txt')->assertNotFound();

        // Sitemaps include visible indexable entries and exclude noindex & drafts
        foreach (['/sitemap.xml', '/sitemap-live.xml'] as $sitemapPath) {
            $this->get($sitemapPath)
                ->assertOk()
                ->assertSee($visiblePost->publicUrl())
                ->assertDontSee($hiddenNoindex->publicUrl())
                ->assertDontSee($draftPost->publicUrl());
        }

        // /llms.txt and /llms-full.txt
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('Artikel Publik AIO')
            ->assertSee('/llms-full.txt')
            ->assertDontSee('Halaman Rahasia Noindex')
            ->assertDontSee('Draf Belum Terbit');

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('# Artikel Publik AIO')
            ->assertSee('Intisari artikel untuk mesin penjawab.')
            ->assertSee('| Fitur | Status |')
            ->assertSee('### Apa itu llms.txt?')
            ->assertDontSee('Halaman Rahasia Noindex');
    }

    public function test_auto_and_manual_indexnow_and_bing_submission_with_entry_publish_authorization(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'public_values' => ['auto_ping_on_publish' => '1'],
                'encrypted_credentials' => [
                    'indexnow_key' => 'abcdef1234567890abcdef1234567890',
                    'bing_api_key' => 'bing-secret-api-key',
                ],
                'revision' => 1,
            ],
        );

        Http::fake([
            'https://api.indexnow.org/indexnow' => Http::response('', 202),
            'https://ssl.bing.com/webmaster/api.svc/json/SubmitUrlbatch*' => Http::response(['d' => null], 200),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        // Auto-ping on publish
        $this->actingAs($admin)->post(route('posts.store'), [
            'title' => 'Berita Terindeks Otomatis',
            'status' => 'published',
        ])->assertRedirect();

        $post = Entry::where('slug', 'berita-terindeks-otomatis')->firstOrFail();
        $this->assertNotNull($post->last_indexed_at);
        $this->assertSame(2, SeoSubmission::query()->where('trigger', 'auto')->where('status', 'success')->count());

        // User with seo.manage WITHOUT entry:publish is denied manual URL submission
        $seoAnalyst = User::factory()->create();
        $seoAnalyst->givePermissionTo(['dashboard.view', 'seo.manage']);

        $this->actingAs($seoAnalyst)->get(route('seo.index'))->assertOk();
        $this->actingAs($seoAnalyst)->post(route('seo.submit-urls'), [
            'entry_id' => $post->id,
        ])->assertForbidden();

        // Admin (has entry:publish) can submit manually, but foreign URLs are rejected
        $this->actingAs($admin)->post(route('seo.submit-urls'), [
            'urls' => 'https://foreign-domain.example.com/page',
        ])->assertSessionHasErrors('urls');

        $this->actingAs($admin)->post(route('seo.submit-urls'), [
            'entry_id' => $post->id,
        ])->assertRedirect(route('seo.index'));

        $this->assertSame(2, SeoSubmission::query()->where('trigger', 'manual')->where('status', 'success')->count());
    }

    public function test_seo_console_reports_content_gaps_and_fetches_search_console_opportunities(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            [
                'public_values' => ['gsc_property_url' => 'https://example.org/'],
                'encrypted_credentials' => [
                    'gsc_service_account_json' => (string) json_encode(['access_token' => 'fake-gsc-oauth-token']),
                ],
                'revision' => 1,
            ],
        );

        Entry::factory()->create([
            'title' => 'Artikel Tanpa Meta & FAQ',
            'tldr' => null,
            'faqs' => null,
            'meta_description' => null,
            'status' => Entry::STATUS_PUBLISHED,
        ]);

        Http::fake([
            'https://www.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => Http::response([
                'rows' => [
                    [
                        'keys' => ['pendaftaran madrasah terbaik'],
                        'clicks' => 14,
                        'impressions' => 420,
                        'ctr' => 0.0333,
                        'position' => 6.4,
                    ],
                ],
            ], 200),
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->get(route('seo.index', ['fetch_gsc' => 1]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('seo/index')
                ->has('contentOpportunities', 1)
                ->where('gscReport.connected', true)
                ->where('gscReport.rows.0.query', 'pendaftaran madrasah terbaik')
                ->where('gscReport.rows.0.impressions', 420));
    }
}
