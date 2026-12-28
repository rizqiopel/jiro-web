@extends('public.layouts.app')

@section('content')
    <article class="pub-article">
        <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('public.madrasah.announcements.index') }}">{{ __('Pengumuman Resmi') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $announcement->title }}</span>
        </nav>

        <header class="pub-article-header">
            <div class="pub-post-kicker">
                @if ($announcement->is_pinned)
                    <span class="pub-badge">{{ __('Penting') }}</span>
                @endif
                @if ($announcement->published_at)
                    <time datetime="{{ $announcement->published_at->toAtomString() }}">
                        {{ $announcement->published_at->translatedFormat('d F Y') }}
                    </time>
                @endif
            </div>
            <h1 class="pub-title">{{ $announcement->title }}</h1>
            @if (! empty($announcement->excerpt))
                <p class="pub-lead">{{ $announcement->excerpt }}</p>
            @endif
        </header>

        @if ($announcement->attachmentMedia)
            <aside class="pub-tldr" aria-label="{{ __('Lampiran Surat Edaran') }}">
                <p class="pub-tldr-title">{{ __('Lampiran Dokumen Resmi') }}</p>
                <p class="pub-tldr-text">{{ $announcement->attachmentMedia->original_name }}</p>
                <div class="pub-actions" style="margin-top: 0.875rem;">
                    <a class="pub-btn-primary" href="{{ $announcement->attachmentMedia->url }}" target="_blank" rel="noopener noreferrer">
                        {{ __('Unduh Dokumen PDF') }}
                    </a>
                </div>
            </aside>
        @endif

        @php $bodyHtml = $announcement->renderedBodyHtml(); @endphp
        @if ($bodyHtml !== '')
            <div class="pub-prose">{!! $bodyHtml !!}</div>
        @endif

        <div class="pub-actions" style="margin-top: 2rem;">
            <a class="pub-btn-secondary" href="{{ route('public.madrasah.announcements.index') }}">
                {{ __('Semua pengumuman resmi') }}
            </a>
        </div>
    </article>
@endsection
