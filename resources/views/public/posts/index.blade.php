@extends('public.layouts.app')

@section('content')
    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Articles') }}</h1>
        <p class="pub-lead">{{ __('Browse published articles and structured guides.') }}</p>
    </header>

    <form class="pub-search-form" method="GET" action="{{ route('public.posts.index') }}">
        <div class="pub-search-field">
            <label class="pub-field-label" for="public-post-search">{{ __('Search articles') }}</label>
            <input
                id="public-post-search"
                class="pub-input"
                type="search"
                name="q"
                maxlength="120"
                value="{{ $search }}"
                placeholder="{{ __('Type a topic or keyword...') }}"
            >
        </div>
        <button type="submit" class="pub-btn-primary">{{ __('Search') }}</button>
        @if ($search !== '')
            <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">{{ __('Reset') }}</a>
        @endif
    </form>

    @if ($categories->isNotEmpty())
        <nav class="pub-pill-row" aria-label="{{ __('Article categories') }}">
            @foreach ($categories as $category)
                <a class="pub-pill" href="{{ route('public.categories.show', $category->slug) }}">
                    {{ $category->name }} ({{ $category->published_posts_count }})
                </a>
            @endforeach
        </nav>
    @endif

    @if ($posts->count() > 0)
        <section aria-label="{{ __('Articles') }}">
            <div class="pub-post-grid">
                @foreach ($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @endforeach
            </div>

            <div class="pub-pagination">
                <span>
                    {{ __('Page') }} {{ $posts->currentPage() }} / {{ $posts->lastPage() }}
                </span>
                <div class="pub-actions">
                    @if ($posts->previousPageUrl())
                        <a class="pub-btn-secondary" href="{{ $posts->previousPageUrl() }}">{{ __('Previous') }}</a>
                    @endif
                    @if ($posts->nextPageUrl())
                        <a class="pub-btn-secondary" href="{{ $posts->nextPageUrl() }}">{{ __('Next') }}</a>
                    @endif
                </div>
            </div>
        </section>
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">
                {{ $search !== '' ? __('No matching articles found') : __('No articles published yet') }}
            </h2>
            <p class="pub-empty-copy">
                {{ $search !== ''
                    ? __('Try searching with a different keyword or browse all published articles.')
                    : __('This site does not have any public articles yet.') }}
            </p>
            @if ($search !== '')
                <div class="pub-actions">
                    <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">{{ __('Browse all articles') }}</a>
                </div>
            @endif
        </div>
    @endif
@endsection
