@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Pengumuman Resmi') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Pengumuman Resmi') }}</h1>
        <p class="pub-lead">{{ __('Surat edaran, pemberitahuan akademik, dan informasi resmi dari tata usaha lembaga.') }}</p>
    </header>

    @if ($announcements->isNotEmpty())
        <div class="pub-list-stack">
            @foreach ($announcements as $item)
                <article class="pub-meta-box">
                    <div class="pub-post-kicker">
                        @if ($item->is_pinned)
                            <span class="pub-badge">{{ __('Penting') }}</span>
                        @endif
                        @if ($item->published_at)
                            <time datetime="{{ $item->published_at->toAtomString() }}">
                                {{ $item->published_at->translatedFormat('d M Y') }}
                            </time>
                        @endif
                        @if ($item->attachmentMedia)
                            <span>| PDF: {{ $item->attachmentMedia->original_name }}</span>
                        @endif
                    </div>
                    <h2 class="pub-post-title" style="margin-top: 0.375rem;">
                        <a class="pub-post-link" href="{{ $item->publicUrl() }}">{{ $item->title }}</a>
                    </h2>
                    @if (! empty($item->excerpt))
                        <p class="pub-post-excerpt" style="margin-top: 0.375rem;">{{ $item->excerpt }}</p>
                    @endif
                    <div class="pub-actions" style="margin-top: 0.875rem;">
                        <a class="pub-btn-secondary" href="{{ $item->publicUrl() }}">{{ __('Baca pengumuman') }}</a>
                        @if ($item->attachmentMedia)
                            <a class="pub-btn-primary" href="{{ $item->attachmentMedia->url }}" target="_blank" rel="noopener noreferrer">
                                {{ __('Unduh Surat Edaran (PDF)') }}
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if ($announcements->hasPages())
            <nav class="pub-pagination" aria-label="{{ __('Navigasi halaman') }}">
                @if ($announcements->onFirstPage())
                    <span class="pub-btn-secondary" aria-disabled="true">{{ __('Sebelumnya') }}</span>
                @else
                    <a class="pub-btn-secondary" href="{{ $announcements->previousPageUrl() }}">{{ __('Sebelumnya') }}</a>
                @endif
                <span class="pub-meta-small">{{ $announcements->currentPage() }} / {{ $announcements->lastPage() }}</span>
                @if ($announcements->hasMorePages())
                    <a class="pub-btn-secondary" href="{{ $announcements->nextPageUrl() }}">{{ __('Berikutnya') }}</a>
                @else
                    <span class="pub-btn-secondary" aria-disabled="true">{{ __('Berikutnya') }}</span>
                @endif
            </nav>
        @endif
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">{{ __('Belum ada pengumuman resmi') }}</h2>
            <p class="pub-empty-copy">{{ __('Pengumuman dan surat edaran resmi akan ditampilkan di sini setelah diterbitkan.') }}</p>
        </div>
    @endif
@endsection
