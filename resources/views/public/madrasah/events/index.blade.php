@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Agenda & Kalender Akademik') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Agenda & Kalender Akademik') }}</h1>
        <p class="pub-lead">{{ __('Jadwal kegiatan belajar, ujian, penerimaan peserta didik baru, dan agenda madrasah.') }}</p>
    </header>

    <section class="pub-section" aria-labelledby="upcoming-heading">
        <h2 id="upcoming-heading" class="pub-section-title" style="margin-bottom: 1rem;">{{ __('Agenda Mendatang') }}</h2>

        @if ($upcomingEvents->isNotEmpty())
            <div class="pub-list-stack">
                @foreach ($upcomingEvents as $event)
                    <article class="pub-meta-box">
                        <div class="pub-post-kicker">
                            <span class="pub-badge">{{ ucfirst($event->category) }}</span>
                            <time datetime="{{ $event->starts_at->toAtomString() }}">
                                {{ $event->starts_at->translatedFormat('d M Y, H:i') }}
                            </time>
                            @if ($event->ends_at)
                                <span>s.d. {{ $event->ends_at->translatedFormat('d M Y, H:i') }}</span>
                            @endif
                            @if (! empty($event->location))
                                <span>| {{ $event->location }}</span>
                            @endif
                        </div>
                        <h3 class="pub-post-title" style="margin-top: 0.375rem;">{{ $event->title }}</h3>
                        @if (! empty($event->description))
                            <p class="pub-post-excerpt" style="margin-top: 0.375rem;">{{ $event->description }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="pub-empty-state" role="status">
                <h3 class="pub-empty-title">{{ __('Belum ada agenda mendatang') }}</h3>
                <p class="pub-empty-copy">{{ __('Jadwal kegiatan akademik terbaru akan tampil di sini setelah ditambahkan oleh pengelola.') }}</p>
            </div>
        @endif
    </section>

    @if ($pastEvents->isNotEmpty())
        <section class="pub-section" aria-labelledby="past-heading">
            <h2 id="past-heading" class="pub-section-title" style="margin-bottom: 1rem;">{{ __('Arsip Kegiatan Sebelumnya') }}</h2>
            <div class="pub-list-stack">
                @foreach ($pastEvents as $event)
                    <article class="pub-meta-box">
                        <div class="pub-post-kicker">
                            <span class="pub-badge">{{ ucfirst($event->category) }}</span>
                            <time datetime="{{ $event->starts_at->toAtomString() }}">
                                {{ $event->starts_at->translatedFormat('d M Y') }}
                            </time>
                            @if (! empty($event->location))
                                <span>| {{ $event->location }}</span>
                            @endif
                        </div>
                        <h3 class="pub-post-title" style="margin-top: 0.375rem;">{{ $event->title }}</h3>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@endsection
