@props([
    'branding' => [],
    'siteProfile' => [],
    'preset' => [],
    'title' => null,
    'description' => null,
    'canonicalUrl' => null,
    'ogImage' => null,
    'robots' => null,
    'entry' => null,
    'seoEntity' => null,
    'breadcrumbs' => [],
    'isError' => false,
])
@php
    $brandName = $branding['name'] ?? config('app.name', 'Jiro Web');
    $brandTagline = $branding['tagline'] ?? '';
    $brandLogo = $branding['logo'] ?? null;
    $suffix = ! empty($siteProfile['default_title_suffix']) ? $siteProfile['default_title_suffix'] : $brandName;

    $resolvedTitle = isset($title) && $title !== '' && $title !== $brandName
        ? "{$title} - {$suffix}"
        : $brandName;

    $fallbackDesc = ! empty($siteProfile['default_meta_description'])
        ? $siteProfile['default_meta_description']
        : (! empty($siteProfile['site_description'])
            ? $siteProfile['site_description']
            : ($brandTagline !== '' ? __($brandTagline) : $brandName));

    $resolvedDescription = isset($description) && trim((string) $description) !== ''
        ? trim((string) $description)
        : $fallbackDesc;

    $resolvedRobots = ! empty($robots)
        ? $robots
        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    $ogType = ($entry instanceof \App\Models\Entry && $entry->type === \App\Models\Entry::TYPE_POST)
        ? 'article'
        : 'website';

    $resolvedImage = ! empty($ogImage)
        ? $ogImage
        : ($brandLogo ? url($brandLogo) : null);

    $ogLocale = app()->getLocale() === 'id' ? 'id_ID' : 'en_US';

    $jsonLdPayload = ! $isError
        ? app(\App\Support\Seo\JsonLdBuilder::class)->buildScriptPayload(
            branding: $branding,
            siteProfile: $siteProfile,
            preset: $preset,
            entry: $entry instanceof \App\Models\Entry ? $entry : null,
            breadcrumbs: is_array($breadcrumbs) ? $breadcrumbs : [],
            seoEntity: $seoEntity instanceof \App\Contracts\Seoable ? $seoEntity : null,
        )
        : null;
@endphp
<title>{{ $resolvedTitle }}</title>
<meta name="description" content="{{ $resolvedDescription }}">
<meta name="robots" content="{{ $resolvedRobots }}">
@if (! empty($canonicalUrl))
    <link rel="canonical" href="{{ $canonicalUrl }}">
@endif
@if (Route::has('public.llms.txt'))
    <link rel="alternate" type="text/markdown" href="{{ route('public.llms.txt') }}" title="{{ $brandName }} LLMs Index">
@endif
@if (! empty($siteProfile['gsc_verification_code']))
    <meta name="google-site-verification" content="{{ $siteProfile['gsc_verification_code'] }}">
@endif
@if (! empty($siteProfile['bing_verification_code']))
    <meta name="msvalidate.01" content="{{ $siteProfile['bing_verification_code'] }}">
@endif
@if (! empty($siteProfile['yandex_verification_code']))
    <meta name="yandex-verification" content="{{ $siteProfile['yandex_verification_code'] }}">
@endif
<meta property="og:site_name" content="{{ $brandName }}">
<meta property="og:locale" content="{{ $ogLocale }}">
<meta property="og:title" content="{{ $resolvedTitle }}">
<meta property="og:description" content="{{ $resolvedDescription }}">
<meta property="og:type" content="{{ $ogType }}">
@if (! empty($canonicalUrl))
    <meta property="og:url" content="{{ $canonicalUrl }}">
@endif
@if (! empty($resolvedImage))
    <meta property="og:image" content="{{ $resolvedImage }}">
@endif
@if ($entry instanceof \App\Models\Entry && $entry->type === \App\Models\Entry::TYPE_POST)
    @if ($entry->published_at)
        <meta property="article:published_time" content="{{ $entry->published_at->toAtomString() }}">
    @endif
    @if ($entry->updated_at)
        <meta property="article:modified_time" content="{{ $entry->updated_at->toAtomString() }}">
    @endif
    @if ($entry->primaryCategory)
        <meta property="article:section" content="{{ $entry->primaryCategory->name }}">
    @endif
@endif
<meta name="twitter:card" content="{{ ! empty($resolvedImage) ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $resolvedTitle }}">
<meta name="twitter:description" content="{{ $resolvedDescription }}">
@if (! empty($resolvedImage))
    <meta name="twitter:image" content="{{ $resolvedImage }}">
@endif
<link rel="icon" href="{{ $brandLogo ?: '/jiro-icon.svg' }}" type="image/svg+xml">
@if ($jsonLdPayload !== null)
    <script type="application/ld+json">{!! $jsonLdPayload !!}</script>
@endif
