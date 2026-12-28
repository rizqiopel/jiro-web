@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Galeri Kegiatan') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Galeri Kegiatan') }}</h1>
        <p class="pub-lead">{{ __('Dokumentasi foto dan video kegiatan siswa, santri, serta program madrasah.') }}</p>
    </header>

    @if ($albums->isNotEmpty())
        <div class="pub-post-grid">
            @foreach ($albums as $album)
                <article class="pub-post-card">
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
                        <div class="pub-post-kicker">
                            @if ($album->event_date)
                                <time datetime="{{ $album->event_date->format('Y-m-d') }}">
                                    {{ $album->event_date->translatedFormat('d M Y') }}
                                </time>
                                <span>|</span>
                            @endif
                            <span>{{ $album->items_count }} {{ __('dokumentasi') }}</span>
                        </div>
                        <h2 class="pub-post-title">
                            <a class="pub-post-link" href="{{ $album->publicUrl() }}">{{ $album->title }}</a>
                        </h2>
                        @if (! empty($album->description))
                            <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($album->description, 140) }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">{{ __('Belum ada album galeri') }}</h2>
            <p class="pub-empty-copy">{{ __('Dokumentasi foto dan video kegiatan akan tampil di sini setelah diterbitkan melalui panel admin.') }}</p>
        </div>
    @endif
@endsection
