<?php

namespace Tests\Feature;

use App\Models\Madrasah\MadrasahAdmission;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahApplicant;
use App\Models\Madrasah\MadrasahDonationProgram;
use App\Models\Madrasah\MadrasahEvent;
use App\Models\Madrasah\MadrasahStaff;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Themes\ThemeManager;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MadrasahPresetAndReleaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    public function test_madrasah_routes_return_404_when_blog_preset_is_active(): void
    {
        config(['jiro-presets.active' => 'blog']);

        $this->get('/unit')->assertNotFound();
        $this->get('/guru-staf')->assertNotFound();
        $this->get('/pengumuman')->assertNotFound();
        $this->get('/agenda')->assertNotFound();
        $this->get('/ppdb')->assertNotFound();
        $this->get('/galeri')->assertNotFound();
        $this->get('/donasi')->assertNotFound();

        $this->actingAs($this->admin())
            ->get('/admin/madrasah/units')
            ->assertNotFound();
    }

    public function test_admin_can_manage_all_madrasah_modules_and_public_pages_render(): void
    {
        config(['jiro-presets.active' => 'madrasah']);
        $admin = $this->admin();

        $pdf = Media::factory()->create([
            'original_name' => 'surat-edaran-ppdb.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'path' => '2026/12/surat-edaran-ppdb.pdf',
            'width' => null,
            'height' => null,
        ]);

        // 1. Units CRUD
        $this->actingAs($admin)
            ->post(route('madrasah.units.store'), [
                'name' => 'MA Al-Falah',
                'level' => 'MA',
                'accreditation' => 'A',
                'headmaster' => 'H. Ahmad Fauzi',
                'summary' => 'Madrasah Aliyah unggulan sains dan kitab.',
                'featured_programs' => ['Tahfidz 10 Juz', 'Olimpiade Sains'],
                'facilities' => ['Lab Komputer', 'Perpustakaan'],
                'is_active' => true,
            ])
            ->assertRedirect(route('madrasah.units.index'));

        $unit = MadrasahUnit::query()->where('slug', 'ma-al-falah')->firstOrFail();

        // 2. Staff CRUD
        $this->actingAs($admin)
            ->post(route('madrasah.staff.store'), [
                'name' => 'Ust. Salman Hakim',
                'position' => 'Wakil Kepala Kurikulum',
                'group_type' => 'pimpinan',
                'unit_id' => $unit->id,
                'subject_or_role' => 'Fiqih & Ushul',
                'is_active' => true,
            ])
            ->assertRedirect(route('madrasah.staff.index'));

        // 3. Announcement with PDF circular + Agenda Event
        $this->actingAs($admin)
            ->post(route('madrasah.announcements.store'), [
                'title' => 'Edaran Ujian Akhir Semester',
                'excerpt' => 'Jadwal lengkap ujian semester ganjil.',
                'content_markdown' => '## Jadwal Ujian\n\nPelaksanaan dimulai hari Senin.',
                'attachment_media_id' => $pdf->id,
                'is_pinned' => true,
                'status' => 'published',
            ])
            ->assertRedirect(route('madrasah.announcements.index'));

        $announcement = MadrasahAnnouncement::query()->where('slug', 'edaran-ujian-akhir-semester')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('madrasah.events.store'), [
                'title' => 'Pembagian Rapor Semester',
                'category' => 'akademik',
                'location' => 'Aula Utama',
                'starts_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
                'is_published' => true,
            ])
            ->assertRedirect(route('madrasah.announcements.index'));

        // 4. PPDB Admissions Config + Public Online Registration
        $this->actingAs($admin)
            ->put(route('madrasah.admissions.update'), [
                'academic_year' => '2026/2027',
                'is_open' => true,
                'headline' => 'PPDB Resmi 2026/2027',
                'summary' => 'Pendaftaran terbuka untuk jenjang MA.',
                'registration_mode' => 'hybrid',
                'committee_whatsapp' => '6281234567890',
                'brochure_media_id' => $pdf->id,
                'flow_steps' => [
                    ['title' => 'Isi Formulir', 'description' => 'Isi data calon siswa secara online.'],
                ],
                'requirements' => ['Fotokopi KK', 'Akta Kelahiran'],
            ])
            ->assertRedirect(route('madrasah.admissions.edit'));

        // Public applicant submits PPDB form
        $this->post(route('public.madrasah.admissions.submit'), [
            'student_name' => 'Aisyah Rahma',
            'guardian_name' => 'Budi Santoso',
            'whatsapp_number' => '081298765432',
            'unit_id' => $unit->id,
            'previous_school' => 'MTs Negeri 1',
        ])->assertRedirect(route('public.madrasah.admissions.index'));

        $applicant = MadrasahApplicant::query()->where('student_name', 'Aisyah Rahma')->firstOrFail();
        $this->assertSame('new', $applicant->status);

        $this->actingAs($admin)
            ->patch(route('madrasah.admissions.applicants.update', $applicant), ['status' => 'accepted'])
            ->assertRedirect(route('madrasah.admissions.edit'));
        $this->assertSame('accepted', $applicant->fresh()?->status);

        // 5. Gallery Album + YouTube embed
        $this->actingAs($admin)
            ->post(route('madrasah.albums.store'), [
                'title' => 'Wisuda Tahfidz 2026',
                'description' => 'Dokumentasi wisuda tahfidz angkatan terbaru.',
                'event_date' => '2026-06-15',
                'is_published' => true,
            ])
            ->assertRedirect(route('madrasah.albums.index'));

        $album = MadrasahAlbum::query()->where('slug', 'wisuda-tahfidz-2026')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('madrasah.albums.items.store', $album), [
                'type' => 'youtube',
                'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'caption' => 'Video Sambutan Wisuda',
            ])
            ->assertRedirect(route('madrasah.albums.index'));

        // 6. Donation Program
        $this->actingAs($admin)
            ->post(route('madrasah.donations.store'), [
                'title' => 'Wakaf Pembangunan Perpustakaan',
                'summary' => 'Dukungan pembangunan ruang baca santri.',
                'bank_accounts' => [
                    ['bank' => 'BSI', 'account_number' => '7123456789', 'account_name' => 'Yayasan Al-Falah'],
                ],
                'whatsapp_confirmation' => '6281234567890',
                'is_active' => true,
            ])
            ->assertRedirect(route('madrasah.donations.index'));

        // Verify all public Blade routes render cleanly with real data
        $this->get('/')
            ->assertOk()
            ->assertSee('MA Al-Falah')
            ->assertSee('Edaran Ujian Akhir Semester')
            ->assertSee('Pembagian Rapor Semester');

        $this->get(route('public.madrasah.units.index'))->assertOk()->assertSee('MA Al-Falah');
        $this->get($unit->publicUrl())->assertOk()->assertSee('Tahfidz 10 Juz')->assertSee('Ust. Salman Hakim')->assertSee('EducationalOrganization');
        $this->get(route('public.madrasah.staff.index'))->assertOk()->assertSee('Ust. Salman Hakim');
        $this->get(route('public.madrasah.announcements.index'))->assertOk()->assertSee('surat-edaran-ppdb.pdf');
        $this->get($announcement->publicUrl())->assertOk()->assertSee('Edaran Ujian Akhir Semester')->assertSee('NewsArticle');
        $this->get(route('public.madrasah.events.index'))->assertOk()->assertSee('Pembagian Rapor Semester');
        $this->get(route('public.madrasah.admissions.index'))->assertOk()->assertSee('PPDB Resmi 2026/2027')->assertSee('Fotokopi KK');
        $this->get(route('public.madrasah.albums.index'))->assertOk()->assertSee('Wisuda Tahfidz 2026');
        $this->get($album->publicUrl())->assertOk()->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');
        $this->get(route('public.madrasah.donations.index'))->assertOk()->assertSee('7123456789')->assertSee('Yayasan Al-Falah');

        // Verify SEO sitemap & LLMs endpoints include Madrasah entities
        $this->get('/sitemap-live.xml')
            ->assertOk()
            ->assertSee('/unit/ma-al-falah', false)
            ->assertSee('/pengumuman/edaran-ujian-akhir-semester', false)
            ->assertSee('/ppdb</loc>', false);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('## Educational Units', false)
            ->assertSee('MA Al-Falah (MA)', false)
            ->assertSee('Edaran Ujian Akhir Semester', false);

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('Type: madrasah_unit', false)
            ->assertSee('Type: madrasah_announcement', false)
            ->assertSee('Type: madrasah_donation', false);

        // Viewer cannot manage madrasah modules
        $viewer = User::factory()->create();
        $viewer->assignRole('Viewer');
        $this->actingAs($viewer)->get(route('madrasah.units.index'))->assertForbidden();
    }

    public function test_jiro_preset_command_with_seed_populates_blog_and_madrasah_idempotently(): void
    {
        $this->assertSame(0, Artisan::call('jiro:preset', ['preset' => 'blog', '--seed' => true]));
        $this->assertSame(0, Artisan::call('jiro:preset', ['preset' => 'blog', '--seed' => true]));

        $this->get('/')->assertOk()->assertSee('Panduan Struktur Konten Ramah SEO, GEO, AIO, dan LLMO');

        $this->assertSame(0, Artisan::call('jiro:preset', ['preset' => 'madrasah', '--seed' => true]));
        $this->assertSame(0, Artisan::call('jiro:preset', ['preset' => 'madrasah', '--seed' => true]));

        $this->assertSame(2, MadrasahUnit::query()->count());
        $this->assertSame(3, MadrasahStaff::query()->count());
        $this->assertSame(1, MadrasahAnnouncement::query()->count());
        $this->assertSame(1, MadrasahEvent::query()->count());
        $this->assertSame(1, MadrasahAdmission::query()->count());
        $this->assertSame(1, MadrasahAlbum::query()->count());
        $this->assertSame(1, MadrasahDonationProgram::query()->count());
    }

    public function test_single_madrasah_scope_adapts_public_navigation_and_preserves_active_theme(): void
    {
        config(['jiro-presets.active' => 'madrasah']);
        $admin = $this->admin();

        $this->assertSame(0, Artisan::call('jiro:preset', ['preset' => 'madrasah', '--seed' => true]));

        $this->actingAs($admin)
            ->post(route('themes.activate'), ['slug' => 'minimal-read'])
            ->assertRedirect(route('themes.index'));

        $revision = SiteSetting::query()->findOrFail(1)->revision;

        $this->actingAs($admin)
            ->put(route('site-settings.update'), [
                'revision' => $revision,
                'madrasah_scope' => 'single',
            ])
            ->assertRedirect(route('site-settings.edit'));

        // Active theme is preserved when updating site settings
        $this->assertSame('minimal-read', app(ThemeManager::class)->activeSlug());

        // Switch back to madrasah-nusantara to verify single-school homepage & PPDB adaptation
        $this->actingAs($admin)
            ->post(route('themes.activate'), ['slug' => 'madrasah-nusantara'])
            ->assertRedirect(route('themes.index'));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Lihat Unit Pendidikan')
            ->assertSee('Pimpinan &amp; pendidik', false);

        $this->get('/ppdb')
            ->assertOk()
            ->assertDontSee('Unit / Jenjang Tujuan');
    }
}
