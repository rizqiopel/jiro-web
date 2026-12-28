@extends('public.layouts.app')

@section('content')
    @php
        $posts = $latestPosts ?? collect();
        $spotlight = $posts->first();
        $remainingPosts = $posts->slice(1);
        $categoryList = $categories ?? collect();
    @endphp

    <section class="pub-masthead" aria-labelledby="masthead-heading" data-reveal>
        <div>
            <h1 id="masthead-heading" class="pub-title">{{ $branding['name'] }}</h1>
            @if (! empty($siteProfile['site_description']))
                <p class="pub-lead">{{ $siteProfile['site_description'] }}</p>
            @elseif (! empty($branding['tagline']))
                <p class="pub-lead">{{ __($branding['tagline']) }}</p>
            @endif
            @if ($posts->isNotEmpty())
                <div class="pub-actions" style="margin-top: 1.25rem;">
                    <a class="pub-btn-primary" href="{{ $spotlight->publicUrl() }}">
                        {{ __('Read featured article') }}
                    </a>
                    <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">
                        {{ __('Browse all articles') }}
                    </a>
                </div>
            @endif
        </div>

        <aside class="pub-meta-box" aria-label="{{ __('Publication profile') }}">
            <h2 class="pub-meta-heading">{{ __('Publication profile') }}</h2>
            <dl class="pub-meta-list">
                <div class="pub-meta-row">
                    <dt class="pub-meta-term">{{ __('Active mode') }}</dt>
                    <dd class="pub-meta-val">{{ $preset['label'] }}</dd>
                </div>
                <div class="pub-meta-row">
                    <dt class="pub-meta-term">{{ __('Language') }}</dt>
                    <dd class="pub-meta-val">{{ app()->getLocale() === 'id' ? 'Bahasa Indonesia' : 'English' }}</dd>
                </div>
                @if (! empty($siteProfile['public_email']) || ! empty($support['email']))
                    <div class="pub-meta-row">
                        <dt class="pub-meta-term">{{ __('Editorial contact') }}</dt>
                        <dd class="pub-meta-val">
                            @php $contactEmail = $siteProfile['public_email'] ?: $support['email']; @endphp
                            <a class="pub-footer-link" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                        </dd>
                    </div>
                @endif
            </dl>
        </aside>
    </section>

    <section class="pub-section" aria-labelledby="latest-publications-heading">
        <div class="pub-section-header" data-reveal>
            <div>
                <h2 id="latest-publications-heading" class="pub-section-title">{{ __('Latest publications') }}</h2>
                <p class="pub-section-subtitle">{{ __('Published articles and pages appear here automatically.') }}</p>
            </div>
            @if ($posts->isNotEmpty())
                <a class="pub-btn-secondary" href="{{ route('public.posts.index') }}">
                    {{ __('Browse all articles') }}
                </a>
            @endif
        </div>

        @if ($categoryList->isNotEmpty())
            <nav class="pub-pill-row" aria-label="{{ __('Categories') }}" data-reveal>
                <a class="pub-pill" href="{{ route('public.posts.index') }}" aria-current="page">{{ __('All articles') }}</a>
                @foreach ($categoryList as $cat)
                    <a class="pub-pill" href="{{ route('public.categories.show', $cat->slug) }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if ($spotlight)
            <article class="pub-featured-card" data-reveal>
                @if ($spotlight->featuredMedia && $spotlight->featuredMedia->is_image)
                    <a class="pub-featured-thumb" href="{{ $spotlight->publicUrl() }}" tabindex="-1" aria-hidden="true">
                        <img
                            src="{{ $spotlight->featuredMedia->medium_url ?? $spotlight->featuredMedia->url }}"
                            alt="{{ $spotlight->featuredMedia->alt_text ?? $spotlight->title }}"
                            width="{{ $spotlight->featuredMedia->width ?? 960 }}"
                            height="{{ $spotlight->featuredMedia->height ?? 540 }}"
                            fetchpriority="high"
                        >
                    </a>
                @endif
                <div class="pub-featured-body">
                    <div class="pub-post-kicker">
                        @if ($spotlight->is_pinned)
                            <span class="pub-badge">{{ __('Featured') }}</span>
                        @endif
                        @if ($spotlight->primaryCategory)
                            <a class="pub-post-cat" href="{{ route('public.categories.show', $spotlight->primaryCategory->slug) }}">
                                {{ $spotlight->primaryCategory->name }}
                            </a>
                        @endif
                        @if ($spotlight->published_at)
                            <time datetime="{{ $spotlight->published_at->toAtomString() }}">
                                {{ $spotlight->published_at->translatedFormat('d M Y') }}
                            </time>
                        @endif
                    </div>
                    <h3 class="pub-section-title">
                        <a class="pub-post-link" href="{{ $spotlight->publicUrl() }}">{{ $spotlight->title }}</a>
                    </h3>
                    @if (! empty($spotlight->tldr))
                        <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($spotlight->tldr, 220) }}</p>
                    @elseif (! empty($spotlight->excerpt))
                        <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($spotlight->excerpt, 220) }}</p>
                    @endif
                    <div class="pub-actions">
                        <a class="pub-btn-primary" href="{{ $spotlight->publicUrl() }}">{{ __('Read article') }}</a>
                    </div>
                </div>
            </article>

            @if ($remainingPosts->isNotEmpty())
                <div class="pub-post-grid">
                    @foreach ($remainingPosts as $index => $post)
                        @include('public.partials.post-card', ['post' => $post, 'revealDelay' => ($index % 3) + 1])
                    @endforeach
                </div>
            @endif
        @else
            <div class="pub-empty-state" role="status" data-reveal>
                <h3 class="pub-empty-title">{{ __('No articles published yet') }}</h3>
                <p class="pub-empty-copy" style="margin-bottom: 0;">
                    {{ __('This site does not have any public articles yet.') }}
                </p>
            </div>
        @endif
    </section>
@endsection
