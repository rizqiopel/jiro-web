@extends('public.layouts.app')

@section('content')
    @php
        $isSingleMadrasah = ($siteProfile['madrasah_scope'] ?? 'yayasan') === 'single';
        $groupOrder = $isSingleMadrasah
            ? [
                'pimpinan' => 'Pimpinan Madrasah',
                'guru' => 'Dewan Guru & Asatidz',
                'staf_tu' => 'Staf Tata Usaha',
                'yayasan' => 'Pembina / Pengurus',
            ]
            : [
                'yayasan' => 'Pengurus Yayasan',
                'pimpinan' => 'Pimpinan Madrasah',
                'guru' => 'Dewan Guru & Asatidz',
                'staf_tu' => 'Staf Tata Usaha',
            ];
    @endphp

    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Pengurus, Guru & Staf') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ $isSingleMadrasah ? __('Pimpinan, Guru & Staf') : __('Pengurus, Guru & Staf') }}</h1>
        <p class="pub-lead">
            {{ $isSingleMadrasah
                ? __('Direktori pimpinan madrasah, dewan guru, dan staf administrasi.')
                : __('Direktori pengurus yayasan, pimpinan madrasah, dewan guru, dan staf administrasi.') }}
        </p>
    </header>

    @if (! $isSingleMadrasah && $units->isNotEmpty())
        <nav class="pub-pill-row" aria-label="{{ __('Filter berdasarkan unit') }}">
            <a class="pub-pill" href="{{ route('public.madrasah.staff.index') }}" @if ($selectedUnit === null) aria-current="page" @endif>
                {{ __('Semua Unit') }}
            </a>
            @foreach ($units as $unit)
                <a
                    class="pub-pill"
                    href="{{ route('public.madrasah.staff.index', ['unit' => $unit->id]) }}"
                    @if ($selectedUnit === $unit->id) aria-current="page" @endif
                >
                    {{ $unit->name }}
                </a>
            @endforeach
        </nav>
    @endif

    @if ($groupedStaff->isNotEmpty())
        @foreach ($groupOrder as $key => $heading)
            @if ($groupedStaff->has($key) && $groupedStaff->get($key)->isNotEmpty())
                <section class="pub-section" aria-labelledby="group-{{ $key }}">
                    <h2 id="group-{{ $key }}" class="pub-section-title" style="margin-bottom: 1.25rem;">{{ $heading }}</h2>
                    <div class="pub-staff-grid">
                        @foreach ($groupedStaff->get($key) as $member)
                            <article class="pub-staff-card">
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
                                    @if ($member->unit)
                                        <p class="pub-meta-small">{{ $member->unit->name }}</p>
                                    @endif
                                    @if (! empty($member->subject_or_role))
                                        <p class="pub-meta-small">{{ $member->subject_or_role }}</p>
                                    @endif
                                    @if (! empty($member->bio))
                                        <p class="pub-post-excerpt" style="margin-top: 0.375rem;">{{ $member->bio }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">{{ __('Belum ada data pengurus atau guru') }}</h2>
            <p class="pub-empty-copy">{{ __('Data direktori pengurus, guru, dan staf tata usaha akan ditampilkan di sini setelah ditambahkan di panel admin.') }}</p>
        </div>
    @endif
@endsection
