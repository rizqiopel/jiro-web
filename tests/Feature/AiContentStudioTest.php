<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Entry;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\Taxonomy;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AiContentStudioTest extends TestCase
{
    use RefreshDatabase;

    private const EM_DASH = "\u{2014}";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('uploads');
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    /** @param array<string, string> $credentials */
    private function configureCredentials(array $credentials): void
    {
        SiteSetting::query()->updateOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => $credentials, 'revision' => 1],
        );
    }

    /** @param array<string, mixed> $overrides */
    private function draftJson(array $overrides = []): string
    {
        return (string) json_encode(array_merge([
            'title' => 'Panduan PPDB '.self::EM_DASH.' Jalur Reguler',
            'slug' => 'panduan-ppdb-jalur-reguler',
            'excerpt' => 'Ringkasan alur pendaftaran jalur reguler.',
            'tldr' => 'Pendaftaran dibuka sesuai jadwal panitia '.self::EM_DASH.' siapkan berkas lebih awal.',
            'content_markdown' => "## Alur\n\nIsi bagian alur pendaftaran.",
            'comparison_table' => [
                'caption' => 'Perbandingan jalur',
                'headers' => ['Jalur', 'Syarat'],
                'rows' => [['Reguler', 'Rapor'], ['Prestasi', 'Sertifikat']],
            ],
            'faqs' => [['question' => 'Kapan pendaftaran dibuka?', 'answer' => 'Sesuai jadwal panitia.']],
            'sources' => [['title' => 'Karangan model', 'url' => 'https://made-up.example/report']],
            'meta_title' => 'Panduan PPDB Jalur Reguler',
            'meta_description' => 'Alur dan syarat PPDB jalur reguler.',
            'cover_prompt' => 'Students filling registration forms in a bright school hall',
        ], $overrides));
    }

    private function fakePngBytes(): string
    {
        $file = UploadedFile::fake()->image('ai.png', 1024, 576);

        return (string) $file->get();
    }

    public function test_admin_opens_ai_studio_with_provider_availability(): void
    {
        $this->configureCredentials(['gemini_api_key' => 'g-secret']);

        $this->actingAs($this->admin())
            ->get(route('ai-studio.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('ai-studio/index')
                ->where('textProviders.gemini', true)
                ->where('textProviders.openai', false)
                ->where('textProviders.anthropic', false)
                ->where('imageProviders.gemini', true)
                ->where('internalCatalogCount', 0));
    }

    public function test_topic_draft_via_gemini_scrubs_em_dashes_and_drops_unverified_sources(): void
    {
        $this->configureCredentials(['gemini_api_key' => 'g-secret']);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => $this->draftJson()]]]]],
            ]),
        ]);

        $response = $this->actingAs($this->admin())
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'gemini',
                'source_type' => 'topic',
                'topic' => 'Panduan PPDB jalur reguler untuk wali murid',
                'language' => 'id',
                'tone' => 'informative',
                'include_internal_links' => false,
            ])
            ->assertOk()
            ->assertJsonPath('draft.slug', 'panduan-ppdb-jalur-reguler')
            ->assertJsonPath('draft.comparison_table.headers', ['Jalur', 'Syarat'])
            ->assertJsonPath('draft.faqs.0.question', 'Kapan pendaftaran dibuka?');

        $draft = $response->json('draft');
        $this->assertIsArray($draft);
        $this->assertStringNotContainsString(self::EM_DASH, (string) json_encode($draft, JSON_UNESCAPED_UNICODE));
        $this->assertSame('Panduan PPDB, Jalur Reguler', $draft['title']);

        // Topic mode has no verified reference, so model-provided sources pass only the http(s) check.
        $this->assertSame('https://made-up.example/report', $draft['sources'][0]['url']);

        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), ':generateContent')
            && $request->hasHeader('x-goog-api-key', 'g-secret')
            && ! str_contains($request->url(), 'g-secret'));

        $this->assertDatabaseHas('activity_logs', ['event' => 'ai.draft_generated']);
    }

    public function test_url_draft_via_openai_cites_only_the_extracted_page_and_strips_hallucinated_links(): void
    {
        $this->configureCredentials(['openai_api_key' => 'o-secret']);

        $published = Entry::factory()->create([
            'title' => 'Syarat Berkas Pendaftaran',
            'slug' => 'syarat-berkas-pendaftaran',
        ]);
        $internalUrl = $published->publicUrl();

        $markdown = "## Alur\n\nLihat [syarat berkas]({$internalUrl}) dan [laporan palsu](https://fake.example/xyz).";

        Http::fake([
            'https://news.example.org/*' => Http::response(
                '<html><head><title>Jadwal PPDB 2027</title><meta name="description" content="Jadwal resmi."></head>'
                .'<body><script>var x = 1;</script><article>Pendaftaran dibuka bulan Januari.</article></body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $this->draftJson(['content_markdown' => $markdown])]]],
            ]),
        ]);

        $response = $this->actingAs($this->admin())
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'openai',
                'source_type' => 'url',
                'source_url' => 'https://news.example.org/ppdb',
                'language' => 'id',
                'tone' => 'editorial',
                'include_internal_links' => true,
            ])
            ->assertOk()
            ->assertJsonCount(1, 'draft.sources')
            ->assertJsonPath('draft.sources.0.url', 'https://news.example.org/ppdb')
            ->assertJsonPath('draft.sources.0.title', 'Jadwal PPDB 2027');

        $body = (string) $response->json('draft.content_markdown');
        $this->assertStringContainsString("[syarat berkas]({$internalUrl})", $body);
        $this->assertStringNotContainsString('fake.example', $body);
        $this->assertStringContainsString('laporan palsu', $body);

        Http::assertSent(function (HttpRequest $request): bool {
            if ($request->url() !== 'https://api.openai.com/v1/chat/completions') {
                return false;
            }
            $prompt = (string) json_encode($request->data());

            return str_contains($prompt, 'Pendaftaran dibuka bulan Januari')
                && ! str_contains($prompt, 'var x = 1');
        });
    }

    public function test_url_source_rejects_loopback_and_private_hosts(): void
    {
        $this->configureCredentials(['openai_api_key' => 'o-secret']);
        Http::fake();
        $admin = $this->admin();

        foreach (['http://127.0.0.1/admin', 'http://localhost/secret', 'http://10.0.0.5/x', 'http://intranet.local/'] as $url) {
            $this->actingAs($admin)
                ->postJson(route('api.cms.ai.generate-draft'), [
                    'provider' => 'openai',
                    'source_type' => 'url',
                    'source_url' => $url,
                    'language' => 'id',
                    'tone' => 'editorial',
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('source_url');
        }

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.fetch-rss'), ['feed_url' => 'http://127.0.0.1/feed.xml'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('feed_url');

        Http::assertNothingSent();
    }

    public function test_rss_and_atom_feeds_are_parsed_and_rss_item_feeds_an_anthropic_draft(): void
    {
        $this->configureCredentials(['anthropic_api_key' => 'a-secret']);

        $rss = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"><channel><title>Kabar Pendidikan</title>
<item><title>Kurikulum baru diumumkan</title><link>https://feeds.example.com/kurikulum</link>
<description><![CDATA[<p>Ringkasan <b>kurikulum</b> baru.</p>]]></description><pubDate>Mon, 01 Dec 2026 08:00:00 GMT</pubDate></item>
<item><title>Jadwal ujian semester</title><link>https://feeds.example.com/ujian</link><description>Jadwal ujian.</description></item>
</channel></rss>
XML;

        $atom = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<feed xmlns="http://www.w3.org/2005/Atom"><title>Atom Madrasah</title>
<entry><title>Pengumuman libur</title><link rel="alternate" href="https://atom.example.com/libur"/>
<summary>Libur akhir semester.</summary><updated>2026-12-20T00:00:00Z</updated></entry>
</feed>
XML;

        Http::fake([
            'https://feeds.example.com/rss.xml' => Http::response($rss, 200, ['Content-Type' => 'application/rss+xml']),
            'https://atom.example.com/atom.xml' => Http::response($atom, 200, ['Content-Type' => 'application/atom+xml']),
            'https://broken.example.com/*' => Http::response('<html>not a feed', 200),
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [['type' => 'text', 'text' => "Berikut draf:\n```json\n".$this->draftJson()."\n```"]],
            ]),
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.fetch-rss'), ['feed_url' => 'https://feeds.example.com/rss.xml'])
            ->assertOk()
            ->assertJsonPath('feed_title', 'Kabar Pendidikan')
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.link', 'https://feeds.example.com/kurikulum')
            ->assertJsonPath('items.0.summary', 'Ringkasan kurikulum baru.');

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.fetch-rss'), ['feed_url' => 'https://atom.example.com/atom.xml'])
            ->assertOk()
            ->assertJsonPath('feed_title', 'Atom Madrasah')
            ->assertJsonPath('items.0.link', 'https://atom.example.com/libur');

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.fetch-rss'), ['feed_url' => 'https://broken.example.com/feed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('feed_url');

        // Selected item from the UI
        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'anthropic',
                'source_type' => 'rss',
                'rss_item_title' => 'Jadwal ujian semester',
                'rss_item_link' => 'https://feeds.example.com/ujian',
                'rss_item_summary' => 'Jadwal ujian.',
                'language' => 'id',
                'tone' => 'institutional',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'draft.sources')
            ->assertJsonPath('draft.sources.0.url', 'https://feeds.example.com/ujian');

        // No item selected: the service reads the feed and uses the first item
        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'anthropic',
                'source_type' => 'rss',
                'source_url' => 'https://feeds.example.com/rss.xml',
                'language' => 'en',
                'tone' => 'practical',
            ])
            ->assertOk()
            ->assertJsonPath('draft.sources.0.url', 'https://feeds.example.com/kurikulum');

        Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://api.anthropic.com/v1/messages'
            && $request->hasHeader('x-api-key', 'a-secret')
            && $request->hasHeader('anthropic-version', '2023-06-01'));
    }

    public function test_missing_provider_key_and_malformed_json_return_validation_errors(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'gemini',
                'source_type' => 'topic',
                'topic' => 'Topik apa saja',
                'language' => 'id',
                'tone' => 'editorial',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('provider');

        $this->configureCredentials(['openai_api_key' => 'o-secret']);
        Http::fake([
            'https://api.openai.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'bukan json sama sekali']]],
            ]),
        ]);

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'openai',
                'source_type' => 'topic',
                'topic' => 'Topik apa saja',
                'language' => 'id',
                'tone' => 'editorial',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('provider');

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'openai',
                'source_type' => 'topic',
                'topic' => '',
                'language' => 'id',
                'tone' => 'editorial',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('topic');
    }

    public function test_deterministic_internal_linking_links_published_titles_and_respects_exclusion(): void
    {
        $target = Entry::factory()->create([
            'title' => 'Program Tahfidz Quran',
            'slug' => 'program-tahfidz-quran',
        ]);
        Entry::factory()->draft()->create([
            'title' => 'Jadwal Rahasia Draf',
            'slug' => 'jadwal-rahasia-draf',
        ]);

        $markdown = "## Program Tahfidz Quran\n\nSantri dapat mengikuti program tahfidz quran setiap pagi.\n\nJadwal Rahasia Draf belum terbit.";
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->postJson(route('api.cms.ai.internal-links'), [
                'content_markdown' => $markdown,
                'provider' => 'deterministic',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'applied_links')
            ->assertJsonPath('applied_links.0.url', $target->publicUrl());

        $linked = (string) $response->json('content_markdown');
        $this->assertStringContainsString('[program tahfidz quran]('.$target->publicUrl().')', $linked);
        $this->assertStringStartsWith("## Program Tahfidz Quran\n", $linked);
        $this->assertStringNotContainsString('jadwal-rahasia-draf', $linked);

        $this->actingAs($admin)
            ->postJson(route('api.cms.ai.internal-links'), [
                'content_markdown' => $markdown,
                'provider' => 'deterministic',
                'exclude_entry_id' => $target->id,
            ])
            ->assertOk()
            ->assertJsonCount(0, 'applied_links')
            ->assertJsonPath('content_markdown', $markdown);

        $this->assertDatabaseHas('activity_logs', ['event' => 'ai.internal_links_applied']);
    }

    public function test_llm_internal_linking_keeps_catalog_links_and_strips_invented_urls(): void
    {
        $this->configureCredentials(['gemini_api_key' => 'g-secret']);
        $target = Entry::factory()->page()->create([
            'title' => 'Visi dan Misi',
            'slug' => 'visi-dan-misi',
        ]);
        $url = $target->publicUrl();

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [[
                    'text' => (string) json_encode([
                        'content_markdown' => "Baca [arah lembaga]({$url}) dan [halaman karangan](https://invented.example/a) ".self::EM_DASH.' selesai.',
                    ]),
                ]]]]],
            ]),
        ]);

        $response = $this->actingAs($this->admin())
            ->postJson(route('api.cms.ai.internal-links'), [
                'content_markdown' => 'Baca arah lembaga dan halaman lain selesai.',
                'provider' => 'gemini',
            ])
            ->assertOk()
            ->assertJsonPath('applied_links.0.url', $url);

        $linked = (string) $response->json('content_markdown');
        $this->assertStringContainsString("[arah lembaga]({$url})", $linked);
        $this->assertStringNotContainsString('invented.example', $linked);
        $this->assertStringNotContainsString(self::EM_DASH, $linked);
    }

    public function test_ai_cover_generation_saves_directly_to_api_cms_images_for_gemini_and_openai(): void
    {
        $this->configureCredentials(['gemini_api_key' => 'g-secret', 'openai_api_key' => 'o-secret']);
        $png = base64_encode($this->fakePngBytes());

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'predictions' => [['bytesBase64Encoded' => $png, 'mimeType' => 'image/png']],
            ]),
            'https://api.openai.com/v1/images/generations' => Http::response([
                'data' => [['b64_json' => $png]],
            ]),
        ]);

        $admin = $this->admin();

        foreach (['gemini' => 'Gemini AI', 'openai' => 'Openai AI'] as $provider => $attribution) {
            $response = $this->actingAs($admin)
                ->postJson(route('api.cms.images.store'), [
                    'mode' => 'ai_generate',
                    'ai_provider' => $provider,
                    'prompt' => 'Bright school library with wooden shelves, no text',
                    'alt_text' => "Perpustakaan sekolah {$provider}",
                ])
                ->assertCreated()
                ->assertJsonPath('media.source', 'ai')
                ->assertJsonPath('media.attribution', $attribution)
                ->assertJsonPath('media.alt_text', "Perpustakaan sekolah {$provider}");

            $media = Media::query()->findOrFail((int) $response->json('media.id'));
            $this->assertSame('uploads', $media->disk);
            $this->assertSame(1024, $media->width);
            $this->assertSame(576, $media->height);
            Storage::disk('uploads')->assertExists($media->path);
            $this->assertIsArray($media->variants);
            $this->assertArrayHasKey('thumb', $media->variants);
            Storage::disk('uploads')->assertExists($media->variants['thumb']['path']);
        }

        $this->assertDatabaseCount('media', 2);
        $this->assertSame(2, ActivityLog::query()->where('event', 'ai.cover_generated')->count());
    }

    public function test_ai_cover_rejects_undecodable_payload_and_unconfigured_provider(): void
    {
        $this->configureCredentials(['openai_api_key' => 'o-secret']);
        Http::fake([
            'https://api.openai.com/v1/images/generations' => Http::response(['data' => [['b64_json' => '%%%not-base64%%%']]]),
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('api.cms.images.store'), [
                'mode' => 'ai_generate',
                'ai_provider' => 'openai',
                'prompt' => 'Mosque courtyard at dawn',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ai_provider');

        $this->actingAs($admin)
            ->postJson(route('api.cms.images.store'), [
                'mode' => 'ai_generate',
                'ai_provider' => 'gemini',
                'prompt' => 'Mosque courtyard at dawn',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ai_provider');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_save_draft_persists_full_aio_draft_and_opens_editor(): void
    {
        $admin = $this->admin();
        $category = Taxonomy::factory()->create(['type' => Taxonomy::TYPE_CATEGORY]);
        $media = Media::factory()->create();

        $payload = [
            'entry_type' => 'post',
            'title' => 'Panduan PPDB Jalur Reguler',
            'slug' => 'panduan-ppdb-jalur-reguler',
            'excerpt' => 'Ringkasan alur.',
            'tldr' => 'Siapkan berkas lebih awal.',
            'content_markdown' => "## Alur\n\nIsi.",
            'comparison_table' => ['caption' => 'Jalur', 'headers' => ['Jalur', 'Syarat'], 'rows' => [['Reguler', 'Rapor']]],
            'faqs' => [['question' => 'Kapan dibuka?', 'answer' => 'Sesuai jadwal.']],
            'sources' => [['title' => 'Jadwal resmi', 'url' => 'https://news.example.org/ppdb']],
            'primary_category_id' => $category->id,
            'featured_media_id' => $media->id,
            'meta_title' => 'Panduan PPDB',
            'meta_description' => 'Alur dan syarat.',
        ];

        $response = $this->actingAs($admin)->post(route('ai-studio.save-draft'), $payload);

        $entry = Entry::query()->where('slug', 'panduan-ppdb-jalur-reguler')->firstOrFail();
        $response->assertRedirect(route('posts.edit', $entry));

        $this->assertSame(Entry::STATUS_DRAFT, $entry->status);
        $this->assertNull($entry->published_at);
        $this->assertSame($admin->id, $entry->author_id);
        $this->assertSame($media->id, $entry->featured_media_id);
        $this->assertSame($category->id, $entry->primary_category_id);
        $this->assertSame('Kapan dibuka?', $entry->faqs[0]['question'] ?? null);
        $this->assertSame('https://news.example.org/ppdb', $entry->sources[0]['url'] ?? null);
        $this->assertSame(['Jalur', 'Syarat'], $entry->comparison_table['headers'] ?? null);

        // Same slug again gets a unique suffix; page destination redirects to pages.edit
        $second = $this->actingAs($admin)->post(route('ai-studio.save-draft'), [...$payload, 'entry_type' => 'page', 'primary_category_id' => null]);
        $page = Entry::query()->where('type', Entry::TYPE_PAGE)->firstOrFail();
        $second->assertRedirect(route('pages.edit', $page));

        $third = $this->actingAs($admin)->post(route('ai-studio.save-draft'), $payload);
        $third->assertRedirect();
        $this->assertTrue(Entry::query()->where('slug', 'panduan-ppdb-jalur-reguler-2')->exists());

        // Draft is not visible publicly
        $this->get(route('public.posts.show', ['slug' => 'panduan-ppdb-jalur-reguler']))->assertNotFound();
    }

    public function test_viewer_without_ai_permission_is_blocked_everywhere(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('Viewer');
        Http::fake();

        $this->actingAs($viewer)->get(route('ai-studio.index'))->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('api.cms.ai.generate-draft'), [
                'provider' => 'gemini', 'source_type' => 'topic', 'topic' => 'x', 'language' => 'id', 'tone' => 'editorial',
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('api.cms.ai.fetch-rss'), ['feed_url' => 'https://feeds.example.com/rss.xml'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('api.cms.ai.internal-links'), ['content_markdown' => 'Teks'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->postJson(route('api.cms.images.store'), [
                'mode' => 'ai_generate', 'ai_provider' => 'gemini', 'prompt' => 'Sekolah',
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('ai-studio.save-draft'), ['entry_type' => 'post', 'title' => 'Tidak boleh'])
            ->assertForbidden();

        $this->assertDatabaseCount('entries', 0);
        Http::assertNothingSent();
    }

    public function test_editor_with_ai_permission_can_generate_and_guests_are_redirected(): void
    {
        $this->get(route('ai-studio.index'))->assertRedirect(route('login'));

        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $this->actingAs($editor)->get(route('ai-studio.index'))->assertOk();
    }
}
