<article class="pub-post-card" data-reveal @if (! empty($revealDelay)) data-reveal-delay="{{ $revealDelay }}" @endif>
    @if ($post->featuredMedia && $post->featuredMedia->is_image)
        <a class="pub-post-thumb" href="{{ $post->publicUrl() }}" tabindex="-1" aria-hidden="true">
            <img
                src="{{ $post->featuredMedia->thumb_url ?? $post->featuredMedia->url }}"
                alt="{{ $post->featuredMedia->alt_text ?? $post->title }}"
                width="{{ $post->featuredMedia->width ?? 640 }}"
                height="{{ $post->featuredMedia->height ?? 360 }}"
                loading="lazy"
            >
        </a>
    @endif

    <div class="pub-post-body">
        <div class="pub-post-kicker">
            @if ($post->primaryCategory)
                <a class="pub-post-cat" href="{{ route('public.categories.show', $post->primaryCategory->slug) }}">
                    {{ $post->primaryCategory->name }}
                </a>
                <span aria-hidden="true">|</span>
            @endif
            @if ($post->published_at)
                <time datetime="{{ $post->published_at->toAtomString() }}">
                    {{ $post->published_at->translatedFormat('d M Y') }}
                </time>
            @endif
        </div>

        <h3 class="pub-post-title">
            <a class="pub-post-link" href="{{ $post->publicUrl() }}">
                {{ $post->title }}
            </a>
        </h3>

        @if (! empty($post->excerpt))
            <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($post->excerpt, 150) }}</p>
        @elseif (! empty($post->tldr))
            <p class="pub-post-excerpt">{{ \Illuminate\Support\Str::limit($post->tldr, 150) }}</p>
        @endif
    </div>
</article>
