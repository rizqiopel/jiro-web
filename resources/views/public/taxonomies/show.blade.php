@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('public.posts.index') }}">{{ __('Articles') }}</a>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ $taxonomy->name }}</h1>
        @if (! empty($taxonomy->description))
            <p class="pub-lead">{{ $taxonomy->description }}</p>
        @endif
    </header>

    @if ($posts->count() > 0)
        <section aria-label="{{ $taxonomy->name }}">
            <div class="pub-post-grid">
                @foreach ($posts as $post)
                    @include('public.partials.post-card', ['post' => $post])
                @endforeach
            </div>

            <div class="pub-pagination">
                <span>{{ __('Page') }} {{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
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
            <h2 class="pub-empty-title">{{ __('No articles in this topic yet') }}</h2>
            <p class="pub-empty-copy">{{ __('Published articles filed under this topic will appear here.') }}</p>
            <div class="pub-actions">
                <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">{{ __('Browse all articles') }}</a>
            </div>
        </div>
    @endif
@endsection
