<?php

namespace Tests\Feature;

use App\Support\Presets\PresetManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteAndPresetTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_renders_server_side_blade_without_inertia_bundle(): void
    {
        config(['jiro-presets.active' => 'blog']);

        $response = $this->withSession(['locale' => 'id'])->get(route('home'));

        $response->assertOk()
            ->assertSee('data-preset="blog"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee('class="pub-bottom-nav"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('Belum ada artikel yang dipublikasikan')
            ->assertSee('rel="canonical"', false)
            ->assertDontSee('/admin/login', false)
            ->assertDontSee('/admin/dashboard', false)
            ->assertDontSee('data-page="app"', false);

        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json; charset=UTF-8')
            ->assertSee('"display": "standalone"', false);
    }

    public function test_switching_jiro_preset_to_madrasah_renders_institutional_theme(): void
    {
        config(['jiro-presets.active' => 'madrasah']);

        $response = $this->withSession(['locale' => 'id'])->get(route('home'));

        $response->assertOk()
            ->assertSee('data-preset="madrasah"', false)
            ->assertSee('Pengumuman Resmi')
            ->assertSee('Agenda Akademik')
            ->assertDontSee('data-page="app"', false);

        $this->assertSame('EducationalOrganization', app(PresetManager::class)->current()['organization_schema']);
        $this->assertTrue(app(PresetManager::class)->hasFeature('admissions'));
    }

    public function test_invalid_preset_falls_back_safely_to_blog(): void
    {
        config(['jiro-presets.active' => 'unknown-niche']);

        $manager = app(PresetManager::class);

        $this->assertSame('blog', $manager->activeKey());
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-preset="blog"', false);
    }

    public function test_admin_root_redirects_to_admin_dashboard_and_then_admin_login_for_guests(): void
    {
        $this->get('/admin')->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->assertSame('/admin/login', route('login', absolute: false));
        $this->assertSame('/admin/dashboard', route('dashboard', absolute: false));
    }

    public function test_artisan_jiro_preset_command_inspects_and_switches_presets(): void
    {
        config(['jiro-presets.active' => 'blog']);

        $this->artisan('jiro:preset')
            ->expectsOutputToContain('Active preset: blog')
            ->assertSuccessful();

        $this->artisan('jiro:preset', ['preset' => 'madrasah'])
            ->expectsOutputToContain('Switched active preset to [madrasah]')
            ->assertSuccessful();

        $this->assertSame('madrasah', config('jiro-presets.active'));

        $this->artisan('jiro:preset', ['preset' => 'not-a-preset'])
            ->expectsOutputToContain('Invalid preset')
            ->assertFailed();
    }
}
