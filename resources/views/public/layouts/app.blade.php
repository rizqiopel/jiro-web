@php
    $brandName = $branding['name'] ?? config('app.name', 'Jiro Web');
    $brandTagline = $branding['tagline'] ?? '';
    $brandLogo = $branding['logo'] ?? null;
    $presetKey = $preset['key'] ?? 'blog';
    $activeTheme = $activeTheme ?? [
        'slug' => 'editorial',
        'base_theme_slug' => 'editorial',
        'css_url' => null,
        'inline_css' => '',
        'tokens' => ['light_accent' => '#0f766e'],
    ];
    $themeColor = $activeTheme['tokens']['light_accent'] ?? '#0f766e';
    $siteProfile = $siteProfile ?? [];
    $publicMenus = $publicMenus ?? ['header' => [], 'footer' => []];
    $currentLocale = app()->getLocale();
    $nextLocale = $currentLocale === 'id' ? 'en' : 'id';
    $isSingleMadrasah = $presetKey === 'madrasah' && (($siteProfile['madrasah_scope'] ?? 'yayasan') === 'single');

    $defaultHeaderItems = $presetKey === 'madrasah'
        ? ($isSingleMadrasah
            ? [
                ['label' => __('Home'), 'url' => route('home'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Guru & Staf'), 'url' => route('public.madrasah.staff.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Pengumuman'), 'url' => route('public.madrasah.announcements.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Agenda'), 'url' => route('public.madrasah.events.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('PPDB'), 'url' => route('public.madrasah.admissions.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Articles'), 'url' => route('public.posts.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Galeri'), 'url' => route('public.madrasah.albums.index'), 'open_in_new_tab' => false, 'children' => []],
            ]
            : [
                ['label' => __('Home'), 'url' => route('home'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Unit'), 'url' => route('public.madrasah.units.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Guru & Staf'), 'url' => route('public.madrasah.staff.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Pengumuman'), 'url' => route('public.madrasah.announcements.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('PPDB'), 'url' => route('public.madrasah.admissions.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Articles'), 'url' => route('public.posts.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Galeri'), 'url' => route('public.madrasah.albums.index'), 'open_in_new_tab' => false, 'children' => []],
                ['label' => __('Donasi'), 'url' => route('public.madrasah.donations.index'), 'open_in_new_tab' => false, 'children' => []],
            ])
        : [
            ['label' => __('Home'), 'url' => route('home'), 'open_in_new_tab' => false, 'children' => []],
            ['label' => __('Articles'), 'url' => route('public.posts.index'), 'open_in_new_tab' => false, 'children' => []],
        ];

    $headerMenuItems = ! empty($publicMenus['header'])
        ? $publicMenus['header']
        : $defaultHeaderItems;
    $footerMenuItems = $publicMenus['footer'] ?? [];
    $currentUrl = url()->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" data-preset="{{ $presetKey }}" data-jiro-theme="{{ $activeTheme['base_theme_slug'] ?? $activeTheme['slug'] ?? 'editorial' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="{{ $themeColor }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <link rel="manifest" href="{{ route('public.manifest') }}">

        <x-seo-head
            :branding="$branding"
            :site-profile="$siteProfile"
            :preset="$preset"
            :title="$title ?? null"
            :description="$description ?? null"
            :canonical-url="$canonicalUrl ?? null"
            :og-image="$ogImage ?? null"
            :robots="$robots ?? null"
            :entry="$seoEntry ?? null"
            :seo-entity="$seoEntity ?? null"
            :breadcrumbs="$breadcrumbs ?? []"
            :is-error="isset($status)"
        />

        <script>
            (function () {
                var stored = null;
                try {
                    stored = localStorage.getItem('jiro.public-theme');
                } catch (e) {
                    stored = null;
                }
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
                if (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.classList.add('pub-anim-ready');
                }
            })();
        </script>

        @fonts
        @vite(['resources/css/public.css'])
        @if (! empty($activeTheme['css_url']))
            <link rel="stylesheet" href="{{ $activeTheme['css_url'] }}">
        @endif
        @if (! empty($activeTheme['inline_css']))
            <style>{!! $activeTheme['inline_css'] !!}</style>
        @endif
    </head>
    <body>
        <a class="pub-skip-link" href="#main-content">{{ __('Skip to main content') }}</a>

        <div class="pub-read-progress" id="pub-read-progress" aria-hidden="true"></div>

        <header class="pub-header">
            <div class="pub-container pub-header-inner">
                <a class="pub-brand" href="{{ route('home') }}">
                    <span class="pub-brand-mark">
                        <img
                            src="{{ $brandLogo ?: '/jiro-icon.svg' }}"
                            alt=""
                            width="24"
                            height="24"
                            fetchpriority="high"
                        >
                    </span>
                    <span class="pub-brand-text">{{ $brandName }}</span>
                </a>

                {{-- Desktop Navigation --}}
                <div class="pub-nav-panel">
                    <nav aria-label="{{ __('Primary navigation') }}">
                        <ul class="pub-nav-list">
                            @foreach ($headerMenuItems as $menuItem)
                                <li>
                                    @if (! empty($menuItem['children']))
                                        <details class="pub-submenu">
                                            <summary class="pub-nav-link pub-submenu-summary">
                                                <span>{{ $menuItem['label'] }}</span>
                                            </summary>
                                            <ul class="pub-submenu-list">
                                                <li>
                                                    <a
                                                        class="pub-nav-link"
                                                        href="{{ $menuItem['url'] }}"
                                                        @if (! empty($menuItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                                                    >
                                                        {{ $menuItem['label'] }}
                                                    </a>
                                                </li>
                                                @foreach ($menuItem['children'] as $childItem)
                                                    <li>
                                                        <a
                                                            class="pub-nav-link"
                                                            href="{{ $childItem['url'] }}"
                                                            @if (! empty($childItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                                                        >
                                                            {{ $childItem['label'] }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    @else
                                        <a
                                            class="pub-nav-link"
                                            href="{{ $menuItem['url'] }}"
                                            @if ($currentUrl === url($menuItem['url'])) aria-current="page" @endif
                                            @if (! empty($menuItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                                        >
                                            {{ $menuItem['label'] }}
                                        </a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <div class="pub-controls">
                        <form class="pub-inline-form" method="POST" action="{{ route('locale.update') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $nextLocale }}">
                            <button
                                type="submit"
                                class="pub-control-btn"
                                aria-label="{{ $nextLocale === 'en' ? __('Switch language to English') : __('Switch language to Indonesian') }}"
                            >
                                {{ strtoupper($currentLocale) }} / {{ strtoupper($nextLocale) }}
                            </button>
                        </form>

                        <button
                            type="button"
                            class="pub-control-btn pub-theme-toggle-btn"
                            aria-pressed="false"
                            data-label-dark="{{ __('Dark theme') }}"
                            data-label-light="{{ __('Light theme') }}"
                        >
                            <span class="pub-theme-label">{{ __('Dark theme') }}</span>
                        </button>
                    </div>
                </div>

                {{-- Mobile Compact Header Actions --}}
                <div class="pub-mobile-top-actions">
                    <button
                        type="button"
                        class="pub-icon-btn pub-theme-toggle-btn"
                        aria-label="{{ __('Dark theme') }}"
                        aria-pressed="false"
                        data-label-dark="{{ __('Dark theme') }}"
                        data-label-light="{{ __('Light theme') }}"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2"></path>
                            <path d="M12 20v2"></path>
                            <path d="m4.93 4.93 1.41 1.41"></path>
                            <path d="m17.66 17.66 1.41 1.41"></path>
                            <path d="M2 12h2"></path>
                            <path d="M20 12h2"></path>
                            <path d="m6.34 17.66-1.41 1.41"></path>
                            <path d="m19.07 4.93-1.41 1.41"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </header>

        <main id="main-content" class="pub-main">
            <div class="pub-container">
                @yield('content')
            </div>
        </main>

        <footer class="pub-footer">
            <div class="pub-container pub-footer-inner">
                <div>
                    <strong>{{ $brandName }}</strong>
                    @if (! empty($siteProfile['footer_notice']))
                        <span>: {{ $siteProfile['footer_notice'] }}</span>
                    @elseif ($brandTagline !== '')
                        <span>: {{ __($brandTagline) }}</span>
                    @endif
                </div>

                <div class="pub-footer-links">
                    @foreach ($footerMenuItems as $footerItem)
                        <a
                            class="pub-footer-link"
                            href="{{ $footerItem['url'] }}"
                            @if (! empty($footerItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                        >
                            {{ $footerItem['label'] }}
                        </a>
                    @endforeach
                    @if (! empty($siteProfile['public_email']))
                        <a class="pub-footer-link" href="mailto:{{ $siteProfile['public_email'] }}">
                            {{ $siteProfile['public_email'] }}
                        </a>
                    @elseif (! empty($support['email']))
                        <a class="pub-footer-link" href="mailto:{{ $support['email'] }}">
                            {{ $support['email'] }}
                        </a>
                    @endif
                    @if (! empty($support['url']))
                        <a class="pub-footer-link" href="{{ $support['url'] }}" rel="noopener noreferrer">
                            {{ __('Support') }}
                        </a>
                    @endif
                </div>
            </div>
        </footer>

        {{-- Mobile Native-Feeling Bottom App Bar (< 640px) --}}
        <nav class="pub-bottom-nav" aria-label="{{ __('Mobile navigation') }}">
            <a class="pub-bottom-item" href="{{ route('home') }}" @if ($currentUrl === route('home')) aria-current="page" @endif>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                <span>{{ __('Home') }}</span>
            </a>

            @if ($presetKey === 'madrasah')
                @if ($isSingleMadrasah)
                    <a class="pub-bottom-item" href="{{ route('public.madrasah.announcements.index') }}" @if (str_starts_with($currentUrl, route('public.madrasah.announcements.index'))) aria-current="page" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 11 18-5v12L3 14v-3z"></path>
                            <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"></path>
                        </svg>
                        <span>{{ __('Pengumuman') }}</span>
                    </a>
                @else
                    <a class="pub-bottom-item" href="{{ route('public.madrasah.units.index') }}" @if (str_starts_with($currentUrl, route('public.madrasah.units.index'))) aria-current="page" @endif>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                        <span>{{ __('Unit') }}</span>
                    </a>
                @endif
                <a class="pub-bottom-item" href="{{ route('public.madrasah.admissions.index') }}" @if ($currentUrl === route('public.madrasah.admissions.index')) aria-current="page" @endif>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect>
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                        <path d="m9 14 2 2 4-4"></path>
                    </svg>
                    <span>PPDB</span>
                </a>
            @else
                <a class="pub-bottom-item" href="{{ route('public.posts.index') }}" @if ($currentUrl === route('public.posts.index')) aria-current="page" @endif>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"></path>
                        <path d="M18 14h-8"></path>
                        <path d="M15 18h-5"></path>
                        <path d="M10 6h8v4h-8V6Z"></path>
                    </svg>
                    <span>{{ __('Articles') }}</span>
                </a>
                <a class="pub-bottom-item" href="{{ route('public.posts.index') }}#public-post-search">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <path d="m21 21-4.3-4.3"></path>
                    </svg>
                    <span>{{ __('Search') }}</span>
                </a>
            @endif

            <button
                type="button"
                class="pub-bottom-item"
                id="pub-sheet-trigger"
                aria-expanded="false"
                aria-controls="pub-mobile-sheet"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="4" x2="20" y1="6" y2="6"></line>
                    <line x1="4" x2="20" y1="12" y2="12"></line>
                    <line x1="4" x2="20" y1="18" y2="18"></line>
                </svg>
                <span>{{ __('Menu') }}</span>
            </button>
        </nav>

        {{-- Mobile Slide-Up App Sheet --}}
        <div class="pub-sheet-backdrop" id="pub-sheet-backdrop" data-open="false" hidden></div>
        <aside
            class="pub-sheet"
            id="pub-mobile-sheet"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Menu') }}"
            data-open="false"
            hidden
        >
            <div class="pub-sheet-handle" aria-hidden="true"></div>
            <div class="pub-sheet-header">
                <strong class="pub-sheet-title">{{ $brandName }}</strong>
                <button type="button" class="pub-control-btn" id="pub-sheet-close" aria-label="{{ __('Close') }}">
                    {{ __('Close') }}
                </button>
            </div>
            <nav aria-label="{{ __('All pages') }}">
                <ul class="pub-sheet-list">
                    @foreach ($headerMenuItems as $menuItem)
                        <li>
                            <a
                                class="pub-sheet-link"
                                href="{{ $menuItem['url'] }}"
                                @if ($currentUrl === url($menuItem['url'])) aria-current="page" @endif
                                @if (! empty($menuItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                            >
                                {{ $menuItem['label'] }}
                            </a>
                            @if (! empty($menuItem['children']))
                                <ul class="pub-sheet-sublist">
                                    @foreach ($menuItem['children'] as $childItem)
                                        <li>
                                            <a
                                                class="pub-sheet-link"
                                                href="{{ $childItem['url'] }}"
                                                @if (! empty($childItem['open_in_new_tab'])) target="_blank" rel="noopener noreferrer" @endif
                                            >
                                                {{ $childItem['label'] }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
            <div class="pub-sheet-footer">
                <form class="pub-inline-form" method="POST" action="{{ route('locale.update') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ $nextLocale }}">
                    <button type="submit" class="pub-control-btn">
                        {{ __('Language') }}: {{ strtoupper($currentLocale) }} / {{ strtoupper($nextLocale) }}
                    </button>
                </form>
                <button
                    type="button"
                    class="pub-control-btn pub-theme-toggle-btn"
                    aria-pressed="false"
                    data-label-dark="{{ __('Dark theme') }}"
                    data-label-light="{{ __('Light theme') }}"
                >
                    <span class="pub-theme-label">{{ __('Dark theme') }}</span>
                </button>
            </div>
        </aside>

        <script>
            (function () {
                var root = document.documentElement;
                var themeBtns = document.querySelectorAll('.pub-theme-toggle-btn');

                function syncThemeButtons() {
                    var isDark = root.dataset.theme === 'dark';
                    themeBtns.forEach(function (btn) {
                        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                        var nextText = isDark
                            ? (btn.getAttribute('data-label-light') || 'Light')
                            : (btn.getAttribute('data-label-dark') || 'Dark');
                        var labelEl = btn.querySelector('.pub-theme-label');
                        if (labelEl) {
                            labelEl.textContent = nextText;
                        } else {
                            btn.setAttribute('aria-label', nextText);
                        }
                    });
                }

                syncThemeButtons();

                themeBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var next = root.dataset.theme === 'dark' ? 'light' : 'dark';
                        root.dataset.theme = next;
                        try {
                            localStorage.setItem('jiro.public-theme', next);
                        } catch (e) {}
                        syncThemeButtons();
                    });
                });

                // Mobile Slide-Up Bottom Sheet
                var sheetTrigger = document.getElementById('pub-sheet-trigger');
                var sheetClose = document.getElementById('pub-sheet-close');
                var sheet = document.getElementById('pub-mobile-sheet');
                var backdrop = document.getElementById('pub-sheet-backdrop');

                function setSheetOpen(open) {
                    if (!sheet || !backdrop || !sheetTrigger) return;
                    sheetTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                    if (open) {
                        backdrop.hidden = false;
                        sheet.hidden = false;
                        requestAnimationFrame(function () {
                            backdrop.setAttribute('data-open', 'true');
                            sheet.setAttribute('data-open', 'true');
                        });
                        if (sheetClose) sheetClose.focus();
                    } else {
                        backdrop.setAttribute('data-open', 'false');
                        sheet.setAttribute('data-open', 'false');
                        window.setTimeout(function () {
                            if (sheet.getAttribute('data-open') === 'false') {
                                backdrop.hidden = true;
                                sheet.hidden = true;
                            }
                        }, 260);
                    }
                }

                if (sheetTrigger) {
                    sheetTrigger.addEventListener('click', function () {
                        var isOpen = sheet && sheet.getAttribute('data-open') === 'true';
                        setSheetOpen(!isOpen);
                    });
                }
                if (sheetClose) {
                    sheetClose.addEventListener('click', function () {
                        setSheetOpen(false);
                        if (sheetTrigger) sheetTrigger.focus();
                    });
                }
                if (backdrop) {
                    backdrop.addEventListener('click', function () {
                        setSheetOpen(false);
                        if (sheetTrigger) sheetTrigger.focus();
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        document.querySelectorAll('details.pub-submenu[open]').forEach(function (el) {
                            el.removeAttribute('open');
                        });
                        if (sheet && sheet.getAttribute('data-open') === 'true') {
                            setSheetOpen(false);
                            if (sheetTrigger) sheetTrigger.focus();
                        }
                    }
                });

                // Reading progress bar
                var progressBar = document.getElementById('pub-read-progress');
                if (progressBar) {
                    var updateProgress = function () {
                        var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                        var ratio = docHeight > 200 ? Math.min(1, Math.max(0, window.scrollY / docHeight)) : 0;
                        progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
                    };
                    window.addEventListener('scroll', updateProgress, { passive: true });
                    updateProgress();
                }

                // Purposeful Scroll-Reveal choreography (runs once per element)
                var reveals = document.querySelectorAll('[data-reveal]');
                if (reveals.length > 0 && 'IntersectionObserver' in window && root.classList.contains('pub-anim-ready')) {
                    var observer = new IntersectionObserver(function (entries) {
                        entries.forEach(function (entry) {
                            if (entry.isIntersecting) {
                                entry.target.classList.add('is-visible');
                                observer.unobserve(entry.target);
                            }
                        });
                    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.06 });

                    reveals.forEach(function (el) {
                        observer.observe(el);
                    });
                } else {
                    reveals.forEach(function (el) {
                        el.classList.add('is-visible');
                    });
                }
            })();
        </script>
    </body>
</html>
