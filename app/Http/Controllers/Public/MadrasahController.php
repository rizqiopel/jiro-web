<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahAdmission;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahApplicant;
use App\Models\Madrasah\MadrasahDonationProgram;
use App\Models\Madrasah\MadrasahEvent;
use App\Models\Madrasah\MadrasahStaff;
use App\Models\Madrasah\MadrasahUnit;
use App\Support\PublicSiteData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MadrasahController extends Controller
{
    public function units(Request $request, PublicSiteData $siteData): View
    {
        $units = MadrasahUnit::query()
            ->where('is_active', true)
            ->with('heroMedia')
            ->withCount(['staff' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('public.madrasah.units.index', [
            ...$siteData->shared(),
            'units' => $units,
            'title' => __('Unit Pendidikan'),
            'description' => __('Daftar jenjang dan unit pendidikan aktif beserta akreditasi, program unggulan, dan fasilitas.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Unit Pendidikan'), 'url' => route('public.madrasah.units.index')],
            ],
        ]);
    }

    public function showUnit(string $slug, PublicSiteData $siteData): View
    {
        $unit = MadrasahUnit::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'heroMedia',
                'staff' => fn ($q) => $q->where('is_active', true)->with('photoMedia')->orderBy('sort_order')->orderBy('name'),
            ])
            ->firstOrFail();

        return view('public.madrasah.units.show', [
            ...$siteData->shared(),
            'unit' => $unit,
            'seoEntity' => $unit,
            'title' => $unit->seoTitle(),
            'description' => $unit->seoDescription(),
            'canonicalUrl' => $unit->seoCanonicalUrl(),
            'ogImage' => $unit->seoImageUrl(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Unit Pendidikan'), 'url' => route('public.madrasah.units.index')],
                ['name' => $unit->name, 'url' => $unit->publicUrl()],
            ],
        ]);
    }

    public function staff(Request $request, PublicSiteData $siteData): View
    {
        $selectedUnit = $request->integer('unit');

        $units = MadrasahUnit::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        $staffQuery = MadrasahStaff::query()
            ->where('is_active', true)
            ->with(['unit:id,name,level', 'photoMedia'])
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($selectedUnit > 0) {
            $staffQuery->where('unit_id', $selectedUnit);
        }

        $grouped = $staffQuery->get()->groupBy('group_type');

        return view('public.madrasah.staff.index', [
            ...$siteData->shared(),
            'groupedStaff' => $grouped,
            'units' => $units,
            'selectedUnit' => $selectedUnit > 0 ? $selectedUnit : null,
            'title' => __('Pengurus, Guru & Staf'),
            'description' => __('Direktori pengurus yayasan, pimpinan madrasah, dewan guru, dan staf tata usaha.'),
            'canonicalUrl' => route('public.madrasah.staff.index'),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Pengurus, Guru & Staf'), 'url' => route('public.madrasah.staff.index')],
            ],
        ]);
    }

    public function announcements(Request $request, PublicSiteData $siteData): View
    {
        $announcements = MadrasahAnnouncement::query()
            ->published()
            ->with(['attachmentMedia', 'author:id,name'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('public.madrasah.announcements.index', [
            ...$siteData->shared(),
            'announcements' => $announcements,
            'title' => __('Pengumuman Resmi'),
            'description' => __('Pengumuman resmi lembaga dan surat edaran yang dapat diunduh langsung.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Pengumuman Resmi'), 'url' => route('public.madrasah.announcements.index')],
            ],
        ]);
    }

    public function showAnnouncement(string $slug, PublicSiteData $siteData): View
    {
        $announcement = MadrasahAnnouncement::query()
            ->published()
            ->where('slug', $slug)
            ->with(['attachmentMedia', 'author:id,name'])
            ->firstOrFail();

        return view('public.madrasah.announcements.show', [
            ...$siteData->shared(),
            'announcement' => $announcement,
            'seoEntity' => $announcement,
            'title' => $announcement->seoTitle(),
            'description' => $announcement->seoDescription(),
            'canonicalUrl' => $announcement->seoCanonicalUrl(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Pengumuman Resmi'), 'url' => route('public.madrasah.announcements.index')],
                ['name' => $announcement->title, 'url' => $announcement->publicUrl()],
            ],
        ]);
    }

    public function events(Request $request, PublicSiteData $siteData): View
    {
        $now = now()->startOfDay();

        $upcoming = MadrasahEvent::query()
            ->where('is_published', true)
            ->where('starts_at', '>=', $now)
            ->orderBy('starts_at')
            ->get();

        $past = MadrasahEvent::query()
            ->where('is_published', true)
            ->where('starts_at', '<', $now)
            ->orderByDesc('starts_at')
            ->limit(20)
            ->get();

        return view('public.madrasah.events.index', [
            ...$siteData->shared(),
            'upcomingEvents' => $upcoming,
            'pastEvents' => $past,
            'title' => __('Agenda & Kalender Akademik'),
            'description' => __('Jadwal kegiatan akademik, ujian, hari besar, dan agenda madrasah.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Agenda & Kalender Akademik'), 'url' => route('public.madrasah.events.index')],
            ],
        ]);
    }

    public function admissions(Request $request, PublicSiteData $siteData): View
    {
        $admission = MadrasahAdmission::current()->load('brochureMedia');
        $units = MadrasahUnit::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'level']);

        return view('public.madrasah.admissions.index', [
            ...$siteData->shared(),
            'admission' => $admission,
            'units' => $units,
            'title' => $admission->headline ?: __('Informasi PPDB').' '.$admission->academic_year,
            'description' => $admission->summary ?: __('Informasi penerimaan peserta didik baru, alur pendaftaran, syarat berkas, dan kontak panitia.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('PPDB'), 'url' => route('public.madrasah.admissions.index')],
            ],
        ]);
    }

    public function submitApplicant(Request $request): RedirectResponse
    {
        $admission = MadrasahAdmission::current();

        abort_unless(
            $admission->is_open && in_array($admission->registration_mode, ['form', 'hybrid'], true),
            403,
        );

        // Simple honeypot check
        if ($request->filled('website_url')) {
            return redirect()
                ->route('public.madrasah.admissions.index')
                ->with('ppdb_success', __('Data pendaftaran Anda telah kami terima. Panitia akan segera menghubungi Anda.'));
        }

        $validated = $request->validate([
            'student_name' => ['required', 'string', 'max:160'],
            'guardian_name' => ['required', 'string', 'max:160'],
            'whatsapp_number' => ['required', 'string', 'min:8', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'unit_id' => ['nullable', 'integer', Rule::exists('madrasah_units', 'id')->where('is_active', true)],
            'previous_school' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        MadrasahApplicant::create([
            'admission_id' => $admission->id,
            'unit_id' => $validated['unit_id'] ?? null,
            'student_name' => trim($validated['student_name']),
            'guardian_name' => trim($validated['guardian_name']),
            'whatsapp_number' => trim($validated['whatsapp_number']),
            'email' => isset($validated['email']) && trim((string) $validated['email']) !== '' ? trim((string) $validated['email']) : null,
            'previous_school' => isset($validated['previous_school']) && trim((string) $validated['previous_school']) !== '' ? trim((string) $validated['previous_school']) : null,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== '' ? trim((string) $validated['notes']) : null,
            'status' => 'new',
        ]);

        return redirect()
            ->route('public.madrasah.admissions.index')
            ->with('ppdb_success', __('Formulir pendaftaran berhasil dikirim. Panitia PPDB akan menghubungi nomor WhatsApp Anda.'));
    }

    public function albums(Request $request, PublicSiteData $siteData): View
    {
        $albums = MadrasahAlbum::query()
            ->where('is_published', true)
            ->with('coverMedia')
            ->withCount('items')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->paginate(12);

        return view('public.madrasah.albums.index', [
            ...$siteData->shared(),
            'albums' => $albums,
            'title' => __('Galeri Kegiatan'),
            'description' => __('Dokumentasi foto dan video kegiatan siswa, santri, dan lembaga.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Galeri Kegiatan'), 'url' => route('public.madrasah.albums.index')],
            ],
        ]);
    }

    public function showAlbum(string $slug, PublicSiteData $siteData): View
    {
        $album = MadrasahAlbum::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->with(['coverMedia', 'items.media'])
            ->firstOrFail();

        return view('public.madrasah.albums.show', [
            ...$siteData->shared(),
            'album' => $album,
            'seoEntity' => $album,
            'title' => $album->seoTitle(),
            'description' => $album->seoDescription(),
            'canonicalUrl' => $album->seoCanonicalUrl(),
            'ogImage' => $album->seoImageUrl(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Galeri Kegiatan'), 'url' => route('public.madrasah.albums.index')],
                ['name' => $album->title, 'url' => $album->publicUrl()],
            ],
        ]);
    }

    public function donations(Request $request, PublicSiteData $siteData): View
    {
        $programs = MadrasahDonationProgram::query()
            ->where('is_active', true)
            ->with('qrisMedia')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();

        return view('public.madrasah.donations.index', [
            ...$siteData->shared(),
            'programs' => $programs,
            'title' => __('Infaq, Wakaf & Donasi'),
            'description' => __('Saluran resmi infaq, wakaf, dan dukungan program pendidikan yayasan.'),
            'canonicalUrl' => $request->url(),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Infaq, Wakaf & Donasi'), 'url' => route('public.madrasah.donations.index')],
            ],
        ]);
    }
}
