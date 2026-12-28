@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('public.madrasah.albums.index') }}">{{ __('Galeri Kegiatan') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $album->title }}</span>
    </nav>

    <header class="pub-article-header">
        @if ($album->event_date)
            <div class="pub-post-kicker">
                <time datetime="{{ $album->event_date->format('Y-m-d') }}">
                    {{ $album->event_date->translatedFormat('d F Y') }}
                </time>
            </div>
        @endif
        <h1 class="pub-title">{{ $album->title }}</h1>
        @if (! empty($album->description))
            <p class="pub-lead">{{ $album->description }}</p>
        @endif
    </header>

    @if ($album->items->isNotEmpty())
        <div class="pub-post-grid">
            @foreach ($album->items as $item)
                @if ($item->type === 'photo' && $item->media && $item->media->is_image)
                    <figure class="pub-post-card" style="margin: 0;">
                        <div class="pub-post-thumb">
                            <img
                                src="{{ $item->media->medium_url ?? $item->media->url }}"
                                alt="{{ $item->caption ?? $item->media->alt_text ?? $album->title }}"
                                width="{{ $item->media->width ?? 800 }}"
                                height="{{ $item->media->height ?? 450 }}"
                                loading="lazy"
                            >
                        </div>
                        @if (! empty($item->caption))
                            <figcaption class="pub-hero-caption">{{ $item->caption }}</figcaption>
                        @endif
                    </figure>
                @elseif ($item->type === 'youtube' && $item->youtubeEmbedUrl() !== null)
                    <figure class="pub-post-card" style="margin: 0;">
                        <div class="pub-post-thumb">
                            <iframe
                                src="{{ $item->youtubeEmbedUrl() }}"
                                title="{{ $item->caption ?: $album->title }}"
                                width="640"
                                height="360"
                                loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allowfullscreen
                                style="width: 100%; height: 100%; border: 0;"
                            ></iframe>
                        </div>
                        @if (! empty($item->caption))
                            <figcaption class="pub-hero-caption">{{ $item->caption }}</figcaption>
                        @endif
                    </figure>
                @endif
            @endforeach
        </div>
    @else
        <div class="pub-empty-state" role="status">
            <p class="pub-empty-copy" style="margin-bottom: 0;">{{ __('Album ini belum memiliki foto atau video.') }}</p>
        </div>
    @endif

    <div class="pub-actions" style="margin-top: 2rem;">
        <a class="pub-btn-secondary" href="{{ route('public.madrasah.albums.index') }}">{{ __('Kembali ke Galeri') }}</a>
    </div>
@endsection
