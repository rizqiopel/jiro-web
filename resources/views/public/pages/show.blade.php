@extends('public.layouts.app')

@section('content')
    <article class="{{ $pageEntry->page_template === 'full-width' ? 'pub-article-wide' : 'pub-article' }}">
        <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
        </nav>

        <header class="pub-article-header">
            <h1 class="pub-title">{{ $pageEntry->title }}</h1>
            @if (! empty($pageEntry->excerpt))
                <p class="pub-lead">{{ $pageEntry->excerpt }}</p>
            @endif
        </header>

        @if ($pageEntry->featuredMedia && $pageEntry->featuredMedia->is_image)
            <figure class="pub-hero-figure">
                <img
                    src="{{ $pageEntry->featuredMedia->url }}"
                    alt="{{ $pageEntry->featuredMedia->alt_text ?? $pageEntry->title }}"
                    width="{{ $pageEntry->featuredMedia->width ?? 1200 }}"
                    height="{{ $pageEntry->featuredMedia->height ?? 675 }}"
                    fetchpriority="high"
                >
                @if (! empty($pageEntry->featuredMedia->caption))
                    <figcaption class="pub-hero-caption">{{ $pageEntry->featuredMedia->caption }}</figcaption>
                @endif
            </figure>
        @endif

        @include('public.partials.aio-blocks', ['entry' => $pageEntry])

        @if ($pageEntry->page_template === 'contact')
            <section class="pub-section" aria-labelledby="public-contact-heading">
                <h2 id="public-contact-heading" class="pub-section-title" style="margin-bottom: 1rem;">
                    {{ __('Official contact information') }}
                </h2>

                <div class="pub-meta-box" style="margin-bottom: 1.5rem;">
                    <dl class="pub-meta-list">
                        @if (! empty($siteProfile['whatsapp_number']))
                            <div class="pub-meta-row">
                                <dt class="pub-meta-term">WhatsApp</dt>
                                <dd class="pub-meta-val">
                                    <a
                                        class="pub-footer-link"
                                        href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $siteProfile['whatsapp_number']) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        {{ $siteProfile['whatsapp_number'] }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                        @if (! empty($siteProfile['public_email']))
                            <div class="pub-meta-row">
                                <dt class="pub-meta-term">{{ __('Official email') }}</dt>
                                <dd class="pub-meta-val">
                                    <a class="pub-footer-link" href="mailto:{{ $siteProfile['public_email'] }}">
                                        {{ $siteProfile['public_email'] }}
                                    </a>
                                </dd>
                            </div>
                        @endif
                        @if (! empty($siteProfile['address']))
                            <div class="pub-meta-row">
                                <dt class="pub-meta-term">{{ __('Location address') }}</dt>
                                <dd class="pub-meta-val">{{ $siteProfile['address'] }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                @if (! empty($siteProfile['maps_embed_url']))
                    <iframe
                        class="pub-map-frame"
                        src="{{ $siteProfile['maps_embed_url'] }}"
                        width="800"
                        height="450"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="{{ __('Location map') }}"
                    ></iframe>
                @endif
            </section>
        @endif
    </article>
@endsection
