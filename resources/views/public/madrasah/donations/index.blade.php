@extends('public.layouts.app')

@section('content')
    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('Infaq, Wakaf & Donasi') }}</span>
    </nav>

    <header class="pub-article-header">
        <h1 class="pub-title">{{ __('Infaq, Wakaf & Donasi') }}</h1>
        <p class="pub-lead">{{ __('Saluran resmi dukungan program pendidikan, pembangunan fasilitas, dan kegiatan sosial yayasan.') }}</p>
    </header>

    @if ($programs->isNotEmpty())
        <div class="pub-list-stack">
            @foreach ($programs as $program)
                @php $waUrl = $program->whatsappUrl($siteProfile['whatsapp_number'] ?? null); @endphp
                <section id="{{ $program->slug }}" class="pub-meta-box">
                    <div class="pub-split-sections">
                        <div>
                            <h2 class="pub-section-title">{{ $program->title }}</h2>
                            @if (! empty($program->summary))
                                <p class="pub-section-subtitle" style="margin-top: 0.375rem;">{{ $program->summary }}</p>
                            @endif

                            @php $descHtml = $program->renderedDescriptionHtml(); @endphp
                            @if ($descHtml !== '')
                                <div class="pub-prose" style="margin-top: 0.875rem;">{!! $descHtml !!}</div>
                            @endif

                            @if (! empty($program->bank_accounts))
                                <h3 class="pub-meta-heading" style="margin-top: 1.25rem;">{{ __('Rekening Resmi Yayasan') }}</h3>
                                <dl class="pub-meta-list">
                                    @foreach ($program->bank_accounts as $acc)
                                        <div class="pub-meta-row">
                                            <dt class="pub-meta-term">{{ $acc['bank'] }}</dt>
                                            <dd class="pub-meta-val">{{ $acc['account_number'] }} ({{ $acc['account_name'] }})</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            @if ($waUrl !== null)
                                <div class="pub-actions" style="margin-top: 1.25rem;">
                                    <a class="pub-btn-primary" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">
                                        {{ __('Konfirmasi Donasi via WhatsApp') }}
                                    </a>
                                </div>
                            @endif
                        </div>

                        @if ($program->qrisMedia && $program->qrisMedia->is_image)
                            <div style="text-align: center;">
                                <h3 class="pub-meta-heading">{{ __('Pindai QRIS Resmi') }}</h3>
                                <img
                                    src="{{ $program->qrisMedia->medium_url ?? $program->qrisMedia->url }}"
                                    alt="QRIS {{ $program->title }}"
                                    width="{{ $program->qrisMedia->width ?? 320 }}"
                                    height="{{ $program->qrisMedia->height ?? 320 }}"
                                    loading="lazy"
                                    style="margin-inline: auto; max-width: 16rem; border-radius: var(--pub-radius-md); border: 1px solid var(--pub-border);"
                                >
                            </div>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="pub-empty-state" role="status">
            <h2 class="pub-empty-title">{{ __('Belum ada program donasi aktif') }}</h2>
            <p class="pub-empty-copy">{{ __('Informasi program infaq, wakaf, dan nomor rekening resmi yayasan akan tampil di sini setelah diaktifkan di panel admin.') }}</p>
        </div>
    @endif
@endsection
