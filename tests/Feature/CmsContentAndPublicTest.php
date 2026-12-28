<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\SiteSetting;
use App\Models\Taxonomy;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CmsContentAndPublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_structured_aio_post_and_taxonomies_render_safely_on_public_blade(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->post(route('taxonomies.store'), [
            'type' => 'category',
            'name' => 'Panduan SEO',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('taxonomies.store'), [
            'type' => 'tag',
            'name' => 'LLMO',
        ])->assertRedirect();

        $category = Taxonomy::where('type', 'category')->firstOrFail();
        $tag = Taxonomy::where('type', 'tag')->firstOrFail();

        $this->actingAs($admin)->post(route('posts.store'), [
            'title' => 'Cara Optimasi Situs untuk Mesin Penjawab',
            'excerpt' => 'Panduan teknis menyusun konten terstruktur.',
            'tldr' => 'Gunakan ringkasan jawaban langsung, tabel terstruktur, dan FAQ semantik.',
            'content_markdown' => "## Langkah Pertama\n\nSusun struktur dokumen yang jelas.\n\n<script>alert('xss')</script>",
            'comparison_table' => [
                'caption' => 'Perbandingan Format Konten',
                'headers' => ['Aspek', 'HTML Mentah', 'Markdown + AIO'],
                'rows' => [
                    ['Keterbacaan LLM', 'Sedang', 'Tinggi'],
                ],
            ],
            'faqs' => [
                [
                    'question' => 'Apakah butuh server Node SSR?',
                    'answer' => 'Tidak, Laravel Blade merender HTML langsung dari PHP di cPanel.',
                ],
            ],
            'sources' => [
                [
                    'title' => 'Dokumentasi Schema.org',
                    'url' => 'https://schema.org/FAQPage',
                    'publisher' => 'Schema.org',
                ],
            ],
            'status' => 'published',
            'is_pinned' => true,
            'primary_category_id' => $category->id,
            'category_ids' => [$category->id],
            'tag_ids' => [$tag->id],
            'meta_title' => 'Panduan Optimasi AIO & LLMO',
            'meta_description' => 'Pelajari cara menyusun artikel ramah mesin pencari dan LLM.',
        ])->assertRedirect();

        $post = Entry::where('type', 'post')->firstOrFail();
        $this->assertSame('cara-optimasi-situs-untuk-mesin-penjawab', $post->slug);

        // Public Home & Blog Archive
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Cara Optimasi Situs untuk Mesin Penjawab');

        $this->get(route('public.posts.index', ['q' => 'Optimasi']))
            ->assertOk()
            ->assertSee('Cara Optimasi Situs untuk Mesin Penjawab');

        // Public Single Post with AIO blocks & stripped XSS
        $this->get(route('public.posts.show', $post->slug))
            ->assertOk()
            ->assertSee('Panduan Optimasi AIO &amp; LLMO', false)
            ->assertSee('Gunakan ringkasan jawaban langsung, tabel terstruktur, dan FAQ semantik.')
            ->assertSee('Perbandingan Format Konten')
            ->assertSee('Apakah butuh server Node SSR?')
            ->assertSee('Dokumentasi Schema.org')
            ->assertDontSee('<script>alert', false);

        // Category & Tag Archives
        $this->get(route('public.categories.show', $category->slug))
            ->assertOk()
            ->assertSee('Cara Optimasi Situs untuk Mesin Penjawab');

        $this->get(route('public.tags.show', $tag->slug))
            ->assertOk()
            ->assertSee('Cara Optimasi Situs untuk Mesin Penjawab');
    }

    public function test_entry_publish_permission_is_enforced_and_draft_or_future_posts_return_404_publicly(): void
    {
        $contributor = User::factory()->create();
        $contributor->givePermissionTo(['entries.view', 'entries.create', 'entries.update']);

        // Contributor without entry:publish cannot publish directly
        $this->actingAs($contributor)->post(route('posts.store'), [
            'title' => 'Unauthorized Publish',
            'status' => 'published',
        ])->assertForbidden();

        // Contributor CAN save draft
        $this->actingAs($contributor)->post(route('posts.store'), [
            'title' => 'Draft Article',
            'status' => 'draft',
        ])->assertRedirect();

        $draft = Entry::where('slug', 'draft-article')->firstOrFail();
        $this->get(route('public.posts.show', $draft->slug))->assertNotFound();

        // Future scheduled post is hidden until published_at arrives
        $future = Entry::factory()->create([
            'slug' => 'future-post',
            'status' => Entry::STATUS_SCHEDULED,
            'published_at' => now()->addHours(3),
        ]);
        $this->get(route('public.posts.show', $future->slug))->assertNotFound();

        $this->travel(4)->hours();
        $this->get(route('public.posts.show', $future->slug))->assertOk();
    }

    public function test_static_pages_menus_reserved_slugs_and_encrypted_site_settings(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        // Reserved slugs cannot be registered as static pages
        $this->actingAs($admin)->post(route('pages.store'), [
            'title' => 'Admin Collision',
            'slug' => 'admin',
            'status' => 'published',
        ])->assertSessionHasErrors('slug');

        // Create Contact page with contact template
        $this->actingAs($admin)->post(route('pages.store'), [
            'title' => 'Hubungi Kami',
            'slug' => 'kontak',
            'content_markdown' => 'Silakan hubungi sekretariat kami pada jam kerja.',
            'page_template' => 'contact',
            'status' => 'published',
        ])->assertRedirect();

        $page = Entry::where('type', 'page')->where('slug', 'kontak')->firstOrFail();

        // Update Header Menu to point to the Contact page
        $this->actingAs($admin)->put(route('menus.update', 'header'), [
            'items' => [
                [
                    'label' => 'Beranda Utama',
                    'type' => 'internal',
                    'url' => '/',
                    'entry_id' => null,
                    'open_in_new_tab' => false,
                    'is_active' => true,
                    'children' => [],
                ],
                [
                    'label' => 'Kontak Resmi',
                    'type' => 'entry',
                    'url' => '',
                    'entry_id' => $page->id,
                    'open_in_new_tab' => false,
                    'is_active' => true,
                    'children' => [],
                ],
            ],
        ])->assertRedirect(route('menus.edit'));

        // Reject non-Google Maps iframe URLs, accept valid settings & encrypt secrets
        $this->actingAs($admin)->put(route('site-settings.update'), [
            'revision' => 0,
            'maps_embed_url' => 'https://evil.example.com/embed',
        ])->assertSessionHasErrors('maps_embed_url');

        $this->actingAs($admin)->put(route('site-settings.update'), [
            'revision' => 0,
            'site_description' => 'Portal publik resmi Jiro Web.',
            'whatsapp_number' => '6281234567890',
            'public_email' => 'humas@example.org',
            'address' => 'Jl. Pendidikan No. 10',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m18',
            'credentials' => [
                'gemini_api_key' => 'super-secret-gemini-key-123',
            ],
        ])->assertRedirect(route('site-settings.edit'));

        // Verify secret is encrypted at rest and never exposed in Inertia props or activity logs
        $rawEncrypted = (string) DB::table('site_settings')->where('id', 1)->value('encrypted_credentials');
        $this->assertStringNotContainsString('super-secret-gemini-key-123', $rawEncrypted);
        $this->assertSame('super-secret-gemini-key-123', SiteSetting::findOrFail(1)->encrypted_credentials['gemini_api_key'] ?? null);

        $this->actingAs($admin)->get(route('site-settings.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $inertia) => $inertia
                ->component('site-settings')
                ->where('credentialStatus.gemini_api_key', true)
                ->missing('encrypted_credentials'));

        // Verify Public Contact Page renders dynamic Header Menu + Contact Profile + Maps iframe
        $this->get('/kontak')
            ->assertOk()
            ->assertSee('Kontak Resmi')
            ->assertSee('humas@example.org')
            ->assertSee('Jl. Pendidikan No. 10')
            ->assertSee('https://www.google.com/maps/embed?pb=!1m18', false);
    }
}
