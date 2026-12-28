@extends('public.layouts.app')

@section('content')
    @php
        $posts = $latestPosts ?? collect();
        $categoryList = $categories ?? collect();
        $units = $madrasahUnits ?? collect();
        $announcements = $madrasahAnnouncements ?? collect();
    @endphp

    <section class="pub-masthead" aria-labelledby="minimal-home-heading" data-reveal>
        <div>
            <h1 id="minimal-home-heading" class="pub-title">{{ $branding['name'] }}</h1>
            @if (! empty($siteProfile['site_description']))
                <p class="pub-lead">{{ $siteProfile['site_description'] }}</p>
            @elseif (! empty($branding['tagline']))
                <p class="pub-lead">{{ __($branding['tagline']) }}</p>
            @endif
        </div>
    </section>

    @if ($categoryList->isNotEmpty())
        <nav class="pub-pill-row" style="margin-top: 1.5rem;" aria-label="{{ __('Categories') }}">
            <a class="pub-pill" href="{{ route('public.posts.index') }}">{{ __('All articles') }}</a>
            @foreach ($categoryList as $cat)
                <a class="pub-pill" href="{{ route('public.categories.show', $cat->slug) }}">{{ $cat->name }}</a>
            @endforeach
        </nav>
    @endif

    @if ($units->isNotEmpty())
        <section class="pub-section" aria-labelledby="mr-units-heading">
            <div class="pub-section-header">
                <h2 id="mr-units-heading" class="pub-section-title">{{ __('Unit Pendidikan') }}</h2>
                <a class="pub-btn-secondary" href="{{ route('public.madrasah.units.index') }}">{{ __('Semua unit') }}</a>
            </div>
            <div class="pub-mr-stream">
                @foreach ($units as $unit)
                    <article class="pub-mr-item">
                        <div class="pub-post-kicker">
                            <span class="pub-badge">{{ $unit->level }}</span>
                            @if (! empty($unit->accreditation))
                                <span>{{ __('Akreditasi') }} {{ $unit->accreditation }}</span>
                            @endif
                        </div>
                        <h3 class="pub-mr-heading">
                            <a class="pub-post-link" href="{{ $unit->publicUrl() }}">{{ $unit->name }}</a>
                        </h3>
                        @if (! empty($unit->summary))
                            <p class="pub-post-excerpt">{{ $unit->summary }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($announcements->isNotEmpty())
        <section class="pub-section" aria-labelledby="mr-ann-heading">
            <div class="pub-section-header">
                <h2 id="mr-ann-heading" class="pub-section-title">{{ __('Pengumuman Resmi') }}</h2>
                <a class="pub-btn-secondary" href="{{ route('public.madrasah.announcements.index') }}">{{ __('Semua pengumuman') }}</a>
            </div>
            <div class="pub-mr-stream">
                @foreach ($announcements as $ann)
                    <article class="pub-mr-item">
                        <div class="pub-post-kicker">
                            @if ($ann->published_at)
                                <time datetime="{{ $ann->published_at->toAtomString() }}">{{ $ann->published_at->translatedFormat('d M Y') }}</time>
                            @endif
                        </div>
                        <h3 class="pub-mr-heading">
                            <a class="pub-post-link" href="{{ $ann->publicUrl() }}">{{ $ann->title }}</a>
                        </h3>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <section class="pub-section" aria-labelledby="mr-posts-heading">
        <div class="pub-section-header">
            <h2 id="mr-posts-heading" class="pub-section-title">{{ __('Latest publications') }}</h2>
            @if ($posts->isNotEmpty())
                <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">{{ __('Browse all articles') }}</a>
            @endif
        </div>

        @if ($posts->isNotEmpty())
            <div class="pub-mr-stream">
                @foreach ($posts as $index => $post)
                    <article class="pub-mr-item" data-reveal data-reveal-delay="{{ ($index % 3) + 1 }}">
                        <div class="pub-post-kicker">
                            @if ($post->primaryCategory)
                                <a class="pub-post-cat" href="{{ route('public.categories.show', $post->primaryCategory->slug) }}">
                                    {{ $post->primaryCategory->name }}
                                </a>
                            @endif
                            @if ($post->published_at)
                                <time datetime="{{ $post->published_at->toAtomString() }}">
                                    {{ $post->published_at->translatedFormat('d M Y') }}
                                </time>
                            @endif
                        </div>
                        <h3 class="pub-mr-heading">
                            <a class="pub-post-link" href="{{ $post->publicUrl() }}">{{ $post->title }}</a>
                        </h3>
                        @if (! empty($post->tldr))
                            <p class="pub-post-excerpt">{{ $post->tldr }}</p>
                        @elseif (! empty($post->excerpt))
                            <p class="pub-post-excerpt">{{ $post->excerpt }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="pub-empty-state" role="status">
                <h3 class="pub-empty-title">{{ __('No articles published yet') }}</h3>
                <p class="pub-empty-copy" style="margin-bottom: 0;">{{ __('This site does not have any public articles yet.') }}</p>
            </div>
        @endif
    </section>
@endsection
