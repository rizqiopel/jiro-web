<?php

namespace Tests\Feature;

use App\Models\CustomTheme;
use App\Models\User;
use App\Support\Themes\ThemeManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ThemeSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['jiro-presets.active' => 'blog']);
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    public function test_three_modular_folder_themes_are_discovered_and_served_safely(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('themes.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('themes/index')
                ->has('folderThemes', 3));

        $this->get('/theme-assets/minimal-read/theme.css')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/css; charset=UTF-8')
            ->assertSee('.pub-mr-stream', false);

        $this->get('/theme-assets/does-not-exist/theme.css')->assertNotFound();
    }

    public function test_activating_minimal_read_renders_its_blade_override_and_tokens(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('themes.activate'), ['slug' => 'minimal-read'])
            ->assertRedirect(route('themes.index'));

        $this->get('/')
            ->assertOk()
            ->assertSee('data-jiro-theme="minimal-read"', false)
            ->assertSee('/theme-assets/minimal-read/theme.css', false)
            ->assertSee('#faf8f5', false)
            ->assertSee('id="minimal-home-heading"', false);
    }

    public function test_admin_can_create_edit_export_import_and_delete_custom_theme(): void
    {
        $admin = $this->admin();
        $tokens = app(ThemeManager::class)->defaultTokens();
        $tokens['light_accent'] = '#1d4ed8';
        $tokens['font_heading'] = 'serif';

        $this->actingAs($admin)
            ->post(route('themes.store'), [
                'name' => 'Tema Biru Kampus',
                'description' => 'Tema kustom biru kampus.',
                'base_theme_slug' => 'editorial',
                'tokens' => $tokens,
                'custom_css' => '</style><script>alert(1)</script>.pub-masthead { border-top-width: 4px; }',
                'activate_now' => true,
            ])
            ->assertRedirect(route('themes.index'));

        $theme = CustomTheme::query()->where('slug', 'tema-biru-kampus')->firstOrFail();

        // Active public site receives custom accent token and sanitized CSS
        $this->get('/')
            ->assertOk()
            ->assertSee('--pub-accent: #1d4ed8;', false)
            ->assertSee('border-top-width: 4px;', false)
            ->assertDontSee('</style><script>', false);

        // Export portable JSON
        $exportRes = $this->actingAs($admin)
            ->get(route('themes.export', ['slug' => $theme->slug]))
            ->assertOk();

        $exportedJson = (string) $exportRes->getContent();
        $this->assertStringContainsString('jiro-web-theme-v1', $exportedJson);
        $this->assertStringContainsString('#1d4ed8', $exportedJson);

        // Import exported JSON creates a new unique custom theme copy
        $this->actingAs($admin)
            ->post(route('themes.import'), ['theme_json' => $exportedJson])
            ->assertRedirect(route('themes.index'));

        $this->assertSame(2, CustomTheme::query()->count());

        // Update theme
        $tokens['light_accent'] = '#7c2d12';
        $this->actingAs($admin)
            ->put(route('themes.update', $theme), [
                'name' => 'Tema Coklat Kampus',
                'description' => 'Diperbarui.',
                'base_theme_slug' => 'minimal-read',
                'tokens' => $tokens,
                'custom_css' => '',
            ])
            ->assertRedirect(route('themes.index'));

        $this->assertSame('Tema Coklat Kampus', $theme->fresh()?->name);

        // Delete active custom theme safely falls back to preset default
        $this->actingAs($admin)
            ->delete(route('themes.destroy', $theme))
            ->assertRedirect(route('themes.index'));

        $this->assertSame('editorial', app(ThemeManager::class)->activeSlug());
    }

    public function test_viewer_and_editor_without_permission_cannot_manage_themes(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $this->actingAs($editor)->get(route('themes.index'))->assertForbidden();
        $this->actingAs($editor)->post(route('themes.activate'), ['slug' => 'minimal-read'])->assertForbidden();
    }

    public function test_make_theme_artisan_command_scaffolds_a_valid_modular_theme(): void
    {
        $slug = 'uji-tema-otomatis';
        $dir = base_path("themes/{$slug}");
        File::deleteDirectory($dir);

        try {
            $exit = Artisan::call('jiro:make-theme', [
                'slug' => $slug,
                '--name' => 'Uji Tema Otomatis',
            ]);

            $this->assertSame(0, $exit);
            $this->assertFileExists("{$dir}/theme.json");
            $this->assertFileExists("{$dir}/theme.css");
            $this->assertTrue(app(ThemeManager::class)->exists($slug, false));
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
