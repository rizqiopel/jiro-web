@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Unit Pendidikan') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Unit Pendidikan') }}</h1>
        <p class="pub-lead">{{ __('Daftar jenjang pendidikan di bawah naungan lembaga beserta akreditasi, program unggulan, dan fasilitas.') }}</p>
    </header>

    @if ($units->isNotEmpty())
        <div class="pub-post-grid">
            @foreach ($units as $unit)
                <article class="pub-post-card">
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
                        <h2 class="pub-post-title">
                            <a class="pub-post-link" href="{{ $unit->publicUrl() }}">{{ $unit->name }}</a>
                        </h2>
                        @if (! empty($unit->summary))
                            <p class="pub-post-excerpt">{{ $unit->summary }}</p>
                        @endif
                        @if (! empty($unit->headmaster))
                            <p class="pub-meta-small">{{ __('Kepala Unit') }}: {{ $unit->headmaster }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">{{ __('Belum ada data unit pendidikan') }}</h2>
            <p class="pub-empty-copy">{{ __('Profil unit pendidikan akan tampil di sini setelah ditambahkan melalui panel admin.') }}</p>
        </div>
    @endif
@endsection
