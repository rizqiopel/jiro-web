@extends('public.layouts.app')

@section('content')
    <article class="pub-article pub-article-wide">
        <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('public.madrasah.units.index') }}">{{ __('Unit Pendidikan') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $unit->name }}</span>
        </nav>

        <header class="pub-article-header">
            <div class="pub-post-kicker">
                <span class="pub-badge">{{ $unit->level }}</span>
                @if (! empty($unit->accreditation))
                    <span>{{ __('Akreditasi') }}: {{ $unit->accreditation }}</span>
                @endif
                @if (! empty($unit->headmaster))
                    <span>| {{ __('Kepala Unit') }}: {{ $unit->headmaster }}</span>
                @endif
            </div>
            <h1 class="pub-title">{{ $unit->name }}</h1>
            @if (! empty($unit->summary))
                <p class="pub-lead">{{ $unit->summary }}</p>
            @endif
        </header>

        @if ($unit->heroMedia && $unit->heroMedia->is_image)
            <figure class="pub-hero-figure">
                <img
                    src="{{ $unit->heroMedia->medium_url ?? $unit->heroMedia->url }}"
                    alt="{{ $unit->heroMedia->alt_text ?? $unit->name }}"
                    width="{{ $unit->heroMedia->width ?? 1200 }}"
                    height="{{ $unit->heroMedia->height ?? 675 }}"
                    fetchpriority="high"
                >
            </figure>
        @endif

        @php $bodyHtml = $unit->renderedDescriptionHtml(); @endphp
        @if ($bodyHtml !== '')
            <div class="pub-prose">{!! $bodyHtml !!}</div>
        @endif

        <div class="pub-section pub-split-sections">
            @if (! empty($unit->featured_programs))
                <section class="pub-meta-box" aria-labelledby="programs-heading">
                    <h2 id="programs-heading" class="pub-section-title">{{ __('Program Unggulan') }}</h2>
                    <ul class="pub-check-list">
                        @foreach ($unit->featured_programs as $program)
                            <li>{{ $program }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (! empty($unit->facilities))
                <section class="pub-meta-box" aria-labelledby="facilities-heading">
                    <h2 id="facilities-heading" class="pub-section-title">{{ __('Fasilitas Pendidikan') }}</h2>
                    <ul class="pub-check-list">
                        @foreach ($unit->facilities as $facility)
                            <li>{{ $facility }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @if ($unit->staff->isNotEmpty())
            <section class="pub-section" aria-labelledby="unit-staff-heading">
                <div class="pub-section-header">
                    <h2 id="unit-staff-heading" class="pub-section-title">{{ __('Pendidik & Tenaga Kependidikan') }}</h2>
                    <a class="pub-btn-secondary" href="{{ route('public.madrasah.staff.index', ['unit' => $unit->id]) }}">
                        {{ __('Lihat semua di direktori') }}
                    </a>
                </div>
                <div class="pub-staff-grid">
                    @foreach ($unit->staff as $member)
                        <div class="pub-staff-card">
                            @if ($member->photoMedia && $member->photoMedia->is_image)
                                <img
                                    class="pub-staff-avatar"
                                    src="{{ $member->photoMedia->thumb_url ?? $member->photoMedia->url }}"
                                    alt="{{ $member->name }}"
                                    width="64"
                                    height="64"
                                    loading="lazy"
                                >
                            @else
                                <div class="pub-staff-avatar pub-staff-initials" aria-hidden="true">
                                    {{ strtoupper(\Illuminate\Support\Str::substr($member->name, 0, 2)) }}
                                </div>
                            @endif
                            <div>
                                <h3 class="pub-staff-name">{{ $member->name }}</h3>
                                <p class="pub-meta-small">{{ $member->position }}</p>
                                @if (! empty($member->subject_or_role))
                                    <p class="pub-meta-small">{{ $member->subject_or_role }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="pub-actions" style="margin-top: 1.5rem;">
            <a class="pub-btn-primary" href="{{ route('public.madrasah.admissions.index') }}">{{ __('Informasi Pendaftaran PPDB') }}</a>
            <a class="pub-btn-secondary" href="{{ route('public.madrasah.units.index') }}">{{ __('Kembali ke daftar unit') }}</a>
        </div>
    </article>
@endsection
