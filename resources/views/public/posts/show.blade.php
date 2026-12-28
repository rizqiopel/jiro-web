@extends('public.layouts.app')

@section('content')
    <article class="pub-article">
        <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('public.posts.index') }}">{{ __('Articles') }}</a>
            @if ($post->primaryCategory)
                <span aria-hidden="true">/</span>
                <a href="{{ route('public.categories.show', $post->primaryCategory->slug) }}">
                    {{ $post->primaryCategory->name }}
                </a>
            @endif
        </nav>

        <header class="pub-article-header">
            <h1 class="pub-title">{{ $post->title }}</h1>

            <div class="pub-article-meta">
                @if ($post->author)
                    <span>{{ $post->author->name }}</span>
                @endif
                @if ($post->published_at)
                    <time datetime="{{ $post->published_at->toAtomString() }}">
                        {{ $post->published_at->translatedFormat('d F Y') }}
                    </time>
                @endif
            </div>
        </header>

        @if ($post->featuredMedia && $post->featuredMedia->is_image)
            <figure class="pub-hero-figure">
                <img
                    src="{{ $post->featuredMedia->url }}"
                    alt="{{ $post->featuredMedia->alt_text ?? $post->title }}"
                    width="{{ $post->featuredMedia->width ?? 1200 }}"
                    height="{{ $post->featuredMedia->height ?? 675 }}"
                    fetchpriority="high"
                >
                @if (! empty($post->featuredMedia->caption))
                    <figcaption class="pub-hero-caption">{{ $post->featuredMedia->caption }}</figcaption>
                @endif
            </figure>
        @endif

        @include('public.partials.aio-blocks', ['entry' => $post])

        @if ($post->tags->isNotEmpty())
            <footer class="pub-section" aria-label="{{ __('Article tags') }}">
                <div class="pub-pill-row" style="margin-bottom: 0;">
                    @foreach ($post->tags as $tag)
                        <a class="pub-pill" href="{{ route('public.tags.show', $tag->slug) }}">
                            #{{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            </footer>
        @endif
    </article>

    @if ($relatedPosts->isNotEmpty())
        <section class="pub-section" aria-labelledby="related-posts-heading">
            <div class="pub-section-header">
                <h2 id="related-posts-heading" class="pub-section-title">{{ __('Related articles') }}</h2>
            </div>
            <div class="pub-post-grid">
                @foreach ($relatedPosts as $related)
                    @include('public.partials.post-card', ['post' => $related])
                @endforeach
            </div>
        </section>
    @endif
@endsection
