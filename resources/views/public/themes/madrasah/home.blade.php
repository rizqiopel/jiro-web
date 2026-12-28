@extends('public.layouts.app')

@section('content')
    @php
        $posts = $latestPosts ?? collect();
        $units = $madrasahUnits ?? collect();
        $announcements = $madrasahAnnouncements ?? collect();
        $events = $madrasahEvents ?? collect();
        $admission = $madrasahAdmission ?? null;
        $albums = $madrasahAlbums ?? collect();
        $counts = $madrasahCounts ?? ['units' => 0, 'staff' => 0];
        $contactEmail = $siteProfile['public_email'] ?? $support['email'] ?? null;
        $isSingleMadrasah = ($siteProfile['madrasah_scope'] ?? 'yayasan') === 'single';
    @endphp

    <section class="pub-masthead" aria-labelledby="institution-heading" data-reveal>
        <div>
            <h1 id="institution-heading" class="pub-title">{{ $branding['name'] }}</h1>
            @if (! empty($siteProfile['site_description']))
                <p class="pub-lead">{{ $siteProfile['site_description'] }}</p>
            @elseif (! empty($branding['tagline']))
                <p class="pub-lead">{{ __($branding['tagline']) }}</p>
            @endif
            <div class="pub-actions" style="margin-top: 1.25rem;">
                @if ($admission && $admission->is_open)
                    <a class="pub-btn-primary" href="{{ route('public.madrasah.admissions.index') }}">
                        {{ __('Informasi PPDB') }} {{ $admission->academic_year }}
                    </a>
                @endif
                @if ($isSingleMadrasah)
                    <a class="pub-btn-secondary" href="{{ route('public.madrasah.announcements.index') }}">
                        {{ __('Pengumuman Resmi') }}
                    </a>
                @else
                    <a class="pub-btn-secondary" href="{{ route('public.madrasah.units.index') }}">
                        {{ __('Lihat Unit Pendidikan') }}
                    </a>
                @endif
            </div>
        </div>

        <aside class="pub-meta-box" aria-label="{{ __('Institution summary') }}">
            <h2 class="pub-meta-heading">{{ __('Institution summary') }}</h2>
            <dl class="pub-meta-list">
                @if (! $isSingleMadrasah && ($counts['units'] ?? 0) > 0)
                    <div class="pub-meta-row">
                        <dt class="pub-meta-term">{{ __('Unit Pendidikan') }}</dt>
                        <dd class="pub-meta-val">{{ $counts['units'] }}</dd>
                    </div>
                @endif
                @if (($counts['staff'] ?? 0) > 0)
                    <div class="pub-meta-row">
                        <dt class="pub-meta-term">{{ $isSingleMadrasah ? __('Guru & Staf') : __('Pengurus, Guru & Staf') }}</dt>
                        <dd class="pub-meta-val">{{ $counts['staff'] }}</dd>
                    </div>
                @endif
                <div class="pub-meta-row">
                    <dt class="pub-meta-term">{{ __('Official email') }}</dt>
                    <dd class="pub-meta-val">
                        @if (! empty($contactEmail))
                            <a class="pub-footer-link" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        @else
                            {{ __('Not configured yet') }}
                        @endif
                    </dd>
                </div>
                @if (! empty($siteProfile['whatsapp_number']))
                    <div class="pub-meta-row">
                        <dt class="pub-meta-term">WhatsApp</dt>
                        <dd class="pub-meta-val">
                            <a
                                class="pub-footer-link"
                                href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $siteProfile['whatsapp_number']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {{ $siteProfile['whatsapp_number'] }}
                            </a>
                        </dd>
                    </div>
                @endif
            </dl>
        </aside>
    </section>

    {{-- App-Like Quick Portal Tiles (Horizontal Snap on Phone, 4-Column on Tablet/Desktop) --}}
    <nav class="pub-quick-rail" aria-label="{{ __('Layanan cepat madrasah') }}" data-reveal data-reveal-delay="1">
        @if ($isSingleMadrasah)
            <a class="pub-quick-tile" href="{{ route('public.madrasah.staff.index') }}">
                <span class="pub-quick-tile-title">{{ __('Guru & Staf') }}</span>
                <span class="pub-quick-tile-sub">{{ __('Pimpinan & pendidik') }}</span>
            </a>
        @else
            <a class="pub-quick-tile" href="{{ route('public.madrasah.units.index') }}">
                <span class="pub-quick-tile-title">{{ __('Unit Pendidikan') }}</span>
                <span class="pub-quick-tile-sub">{{ __('Jenjang & fasilitas') }}</span>
            </a>
        @endif
        <a class="pub-quick-tile" href="{{ route('public.madrasah.announcements.index') }}">
            <span class="pub-quick-tile-title">{{ __('Pengumuman') }}</span>
            <span class="pub-quick-tile-sub">{{ __('Surat edaran PDF') }}</span>
        </a>
        <a class="pub-quick-tile" href="{{ route('public.madrasah.events.index') }}">
            <span class="pub-quick-tile-title">{{ __('Agenda') }}</span>
            <span class="pub-quick-tile-sub">{{ __('Kalender akademik') }}</span>
        </a>
        <a class="pub-quick-tile" href="{{ route('public.madrasah.admissions.index') }}">
            <span class="pub-quick-tile-title">{{ __('PPDB') }}</span>
            <span class="pub-quick-tile-sub">{{ $admission && $admission->is_open ? __('Pendaftaran dibuka') : __('Info penerimaan') }}</span>
        </a>
    </nav>

    @if (! $isSingleMadrasah && $units->isNotEmpty())
        <section class="pub-section" aria-labelledby="madrasah-units-heading">
            <div class="pub-section-header" data-reveal>
                <div>
                    <h2 id="madrasah-units-heading" class="pub-section-title">{{ __('Unit Pendidikan') }}</h2>
                    <p class="pub-section-subtitle">{{ __('Jenjang pendidikan aktif beserta program unggulan dan akreditasi.') }}</p>
                </div>
                <a class="pub-btn-secondary" href="{{ route('public.madrasah.units.index') }}">{{ __('Semua unit') }}</a>
            </div>
            <div class="pub-post-grid">
                @foreach ($units as $index => $unit)
                    <article class="pub-post-card" data-reveal data-reveal-delay="{{ ($index % 3) + 1 }}">
                        @if ($unit->heroMedia && $unit->heroMedia->is_image)
                            <a class="pub-post-thumb" href="{{ $unit->publicUrl() }}" tabindex="-1" aria-hidden="true">
                                <img
                                    src="{{ $unit->heroMedia->thumb_url ?? $unit->heroMedia->url }}"
                                    alt="{{ $unit->heroMedia->alt_text ?? $unit->name }}"
                                    width="{{ $unit->heroMedia->width ?? 640 }}"
                                    height="{{ $unit->heroMedia->height ?? 360 }}"
                                    loading="lazy"
                                >
                            </a>
                        @endif
                        <div class="pub-post-body">
                            <div class="pub-post-kicker">
                                <span class="pub-badge">{{ $unit->level }}</span>
                                @if (! empty($unit->accreditation))
                                    <span>{{ __('Akreditasi') }} {{ $unit->accreditation }}</span>
                                @endif
                            </div>
                            <h3 class="pub-post-title">
                                <a class="pub-post-link" href="{{ $unit->publicUrl() }}">{{ $unit->name }}</a>
                            </h3>
                            @if (! empty($unit->summary))
                                <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($unit->summary, 130) }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <div class="pub-section pub-split-sections">
        <section aria-labelledby="announcements-heading" data-reveal>
            <div class="pub-section-header">
                <div>
                    <h2 id="announcements-heading" class="pub-section-title">{{ __('Pengumuman Resmi') }}</h2>
                    <p class="pub-section-subtitle">{{ __('Surat edaran dan pemberitahuan lembaga.') }}</p>
                </div>
                @if ($announcements->isNotEmpty())
                    <a class="pub-btn-secondary" href="{{ route('public.madrasah.announcements.index') }}">{{ __('Semua pengumuman') }}</a>
                @endif
            </div>

            @if ($announcements->isNotEmpty())
                <div class="pub-list-stack">
                    @foreach ($announcements as $ann)
                        <article class="pub-meta-box">
                            <div class="pub-post-kicker">
                                @if ($ann->is_pinned)
                                    <span class="pub-badge">{{ __('Penting') }}</span>
                                @endif
                                @if ($ann->published_at)
                                    <time datetime="{{ $ann->published_at->toAtomString() }}">
                                        {{ $ann->published_at->translatedFormat('d M Y') }}
                                    </time>
                                @endif
                                @if ($ann->attachmentMedia)
                                    <span>| PDF</span>
                                @endif
                            </div>
                            <h3 class="pub-post-title" style="margin-top: 0.25rem;">
                                <a class="pub-post-link" href="{{ $ann->publicUrl() }}">{{ $ann->title }}</a>
                            </h3>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="pub-empty-state" role="status">
                    <h3 class="pub-empty-title">{{ __('No announcements published yet') }}</h3>
                    <p class="pub-empty-copy" style="margin-bottom: 0;">
                        {{ __('Official school announcements and academic calendar entries will be listed here once published.') }}
                    </p>
                </div>
            @endif
        </section>

        <section aria-labelledby="agenda-heading" data-reveal data-reveal-delay="1">
            <div class="pub-section-header">
                <div>
                    <h2 id="agenda-heading" class="pub-section-title">{{ __('Agenda Akademik') }}</h2>
                    <p class="pub-section-subtitle">{{ __('Jadwal kegiatan mendatang di lingkungan madrasah.') }}</p>
                </div>
                <a class="pub-btn-secondary" href="{{ route('public.madrasah.events.index') }}">{{ __('Lihat agenda') }}</a>
            </div>

            @if ($events->isNotEmpty())
                <div class="pub-list-stack">
                    @foreach ($events as $ev)
                        <article class="pub-meta-box">
                            <div class="pub-post-kicker">
                                <span class="pub-badge">{{ ucfirst($ev->category) }}</span>
                                <time datetime="{{ $ev->starts_at->toAtomString() }}">
                                    {{ $ev->starts_at->translatedFormat('d M Y, H:i') }}
                                </time>
                            </div>
                            <h3 class="pub-post-title" style="margin-top: 0.25rem;">{{ $ev->title }}</h3>
                            @if (! empty($ev->location))
                                <p class="pub-meta-small">{{ $ev->location }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <div class="pub-empty-state" role="status">
                    <h3 class="pub-empty-title">{{ __('Belum ada agenda mendatang') }}</h3>
                    <p class="pub-empty-copy" style="margin-bottom: 0;">
                        {{ __('Agenda kegiatan dan kalender akademik akan ditampilkan di sini setelah ditambahkan dari panel admin.') }}
                    </p>
                </div>
            @endif
        </section>
    </div>

    @if ($posts->isNotEmpty())
        <section class="pub-section" aria-labelledby="madrasah-news-heading">
            <div class="pub-section-header" data-reveal>
                <div>
                    <h2 id="madrasah-news-heading" class="pub-section-title">{{ __('Latest publications') }}</h2>
                    <p class="pub-section-subtitle">{{ __('News, articles, and educational updates.') }}</p>
                </div>
                <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">
                    {{ __('Browse all articles') }}
                </a>
            </div>

            <div class="pub-post-grid">
                @foreach ($posts->take(3) as $index => $post)
                    @include('public.partials.post-card', ['post' => $post, 'revealDelay' => ($index % 3) + 1])
                @endforeach
            </div>
        </section>
    @endif

    @if ($albums->isNotEmpty())
        <section class="pub-section" aria-labelledby="madrasah-gallery-heading">
            <div class="pub-section-header" data-reveal>
                <div>
                    <h2 id="madrasah-gallery-heading" class="pub-section-title">{{ __('Galeri Kegiatan') }}</h2>
                    <p class="pub-section-subtitle">{{ __('Dokumentasi kegiatan terbaru siswa dan santri.') }}</p>
                </div>
                <a class="pub-btn-secondary" href="{{ route('public.madrasah.albums.index') }}">{{ __('Semua galeri') }}</a>
            </div>
            <div class="pub-post-grid">
                @foreach ($albums as $index => $album)
                    <article class="pub-post-card" data-reveal data-reveal-delay="{{ ($index % 3) + 1 }}">
                        @if ($album->coverMedia && $album->coverMedia->is_image)
                            <a class="pub-post-thumb" href="{{ $album->publicUrl() }}" tabindex="-1" aria-hidden="true">
                                <img
                                    src="{{ $album->coverMedia->thumb_url ?? $album->coverMedia->url }}"
                                    alt="{{ $album->coverMedia->alt_text ?? $album->title }}"
                                    width="{{ $album->coverMedia->width ?? 640 }}"
                                    height="{{ $album->coverMedia->height ?? 360 }}"
                                    loading="lazy"
                                >
                            </a>
                        @endif
                        <div class="pub-post-body">
                            <h3 class="pub-post-title">
                                <a class="pub-post-link" href="{{ $album->publicUrl() }}">{{ $album->title }}</a>
                            </h3>
                            <p class="pub-meta-small">{{ $album->items_count }} {{ __('dokumentasi') }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
