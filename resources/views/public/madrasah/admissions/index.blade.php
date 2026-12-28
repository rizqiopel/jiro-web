@extends('public.layouts.app')

@section('content')
    @php
        $waUrl = $admission->whatsappUrl($siteProfile['whatsapp_number'] ?? null);
        $showForm = $admission->is_open && in_array($admission->registration_mode, ['form', 'hybrid'], true);
        $isSingleMadrasah = ($siteProfile['madrasah_scope'] ?? 'yayasan') === 'single';
    @endphp

    <nav class="pub-breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">{{ __('Home') }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ __('PPDB') }}</span>
    </nav>

    <section class="pub-masthead" aria-labelledby="ppdb-heading">
        <div>
            <div class="pub-post-kicker" style="margin-bottom: 0.625rem;">
                <span class="pub-badge">
                    {{ $admission->is_open ? __('Pendaftaran Dibuka') : __('Pendaftaran Ditutup') }}
                </span>
                <span>{{ __('Tahun Ajaran') }} {{ $admission->academic_year }}</span>
            </div>
            <h1 id="ppdb-heading" class="pub-title">
                {{ $admission->headline ?: __('Penerimaan Peserta Didik Baru') . ' ' . $admission->academic_year }}
            </h1>
            @if (! empty($admission->summary))
                <p class="pub-lead">{{ $admission->summary }}</p>
            @endif
            <div class="pub-actions" style="margin-top: 1.25rem;">
                @if ($admission->brochureMedia)
                    <a class="pub-btn-secondary" href="{{ $admission->brochureMedia->url }}" target="_blank" rel="noopener noreferrer">
                        {{ __('Unduh Brosur PPDB (PDF)') }}
                    </a>
                @endif
                @if ($waUrl !== null)
                    <a class="pub-btn-primary" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">
                        {{ __('Hubungi Panitia via WhatsApp') }}
                    </a>
                @endif
            </div>
        </div>

        <aside class="pub-meta-box" aria-label="{{ __('Ringkasan PPDB') }}">
            <h2 class="pub-meta-heading">{{ __('Informasi Singkat') }}</h2>
            <dl class="pub-meta-list">
                <div class="pub-meta-row">
                    <dt class="pub-meta-term">{{ __('Tahun Ajaran') }}</dt>
                    <dd class="pub-meta-val">{{ $admission->academic_year }}</dd>
                </div>
                <div class="pub-meta-row">
                    <dt class="pub-meta-term">{{ __('Status') }}</dt>
                    <dd class="pub-meta-val">{{ $admission->is_open ? __('Dibuka') : __('Ditutup') }}</dd>
                </div>
                @if (! empty($admission->schedule_notes))
                    <div class="pub-meta-row">
                        <dt class="pub-meta-term">{{ __('Jadwal') }}</dt>
                        <dd class="pub-meta-val">{{ $admission->schedule_notes }}</dd>
                    </div>
                @endif
            </dl>
        </aside>
    </section>

    @if (session('ppdb_success'))
        <div class="pub-tldr" role="status" style="margin-top: 1.5rem;">
            <p class="pub-tldr-title">{{ __('Pendaftaran Diterima') }}</p>
            <p class="pub-tldr-text">{{ session('ppdb_success') }}</p>
        </div>
    @endif

    <div class="pub-section pub-split-sections">
        @if (! empty($admission->flow_steps))
            <section class="pub-meta-box" aria-labelledby="flow-heading">
                <h2 id="flow-heading" class="pub-section-title">{{ __('Alur Pendaftaran') }}</h2>
                <ol class="pub-step-list">
                    @foreach ($admission->flow_steps as $step)
                        <li>
                            <strong>{{ $step['title'] }}</strong>
                            @if (! empty($step['description']))
                                <p class="pub-meta-small" style="margin-top: 0.25rem;">{{ $step['description'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        @if (! empty($admission->requirements))
            <section class="pub-meta-box" aria-labelledby="req-heading">
                <h2 id="req-heading" class="pub-section-title">{{ __('Syarat Berkas') }}</h2>
                <ul class="pub-check-list">
                    @foreach ($admission->requirements as $req)
                        <li>{{ $req }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    @if ($showForm)
        <section class="pub-section" aria-labelledby="ppdb-form-heading">
            <div class="pub-article">
                <h2 id="ppdb-form-heading" class="pub-section-title">{{ __('Formulir Pendaftaran Online') }}</h2>
                <p class="pub-section-subtitle" style="margin-bottom: 1.25rem;">
                    {{ __('Lengkapi data calon peserta didik di bawah ini. Panitia PPDB akan menindaklanjuti melalui nomor WhatsApp aktif.') }}
                </p>

                @if ($errors->any())
                    <div class="pub-meta-box" role="alert" style="margin-bottom: 1.25rem; border-color: var(--pub-accent);">
                        <ul style="margin: 0; padding-left: 1.25rem;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('public.madrasah.admissions.submit') }}" class="pub-form-grid">
                    @csrf
                    <div style="position: absolute; left: -9999px;" aria-hidden="true">
                        <label for="website_url">Website</label>
                        <input id="website_url" name="website_url" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="student_name">{{ __('Nama Lengkap Calon Siswa / Santri') }} *</label>
                        <input class="pub-input" id="student_name" name="student_name" type="text" required value="{{ old('student_name') }}">
                    </div>

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="guardian_name">{{ __('Nama Orang Tua / Wali') }} *</label>
                        <input class="pub-input" id="guardian_name" name="guardian_name" type="text" required value="{{ old('guardian_name') }}">
                    </div>

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="whatsapp_number">{{ __('Nomor WhatsApp Aktif') }} *</label>
                        <input class="pub-input" id="whatsapp_number" name="whatsapp_number" type="tel" required placeholder="0812xxxxxxxx" value="{{ old('whatsapp_number') }}">
                    </div>

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="email">{{ __('Email (Opsional)') }}</label>
                        <input class="pub-input" id="email" name="email" type="email" value="{{ old('email') }}">
                    </div>

                    @if (! $isSingleMadrasah && $units->isNotEmpty())
                        <div class="pub-search-field">
                            <label class="pub-field-label" for="unit_id">{{ __('Unit / Jenjang Tujuan') }}</label>
                            <select class="pub-input" id="unit_id" name="unit_id">
                                <option value="">{{ __('Pilih unit pendidikan') }}</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" @selected((string) old('unit_id') === (string) $unit->id)>
                                        {{ $unit->name }} ({{ $unit->level }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="previous_school">{{ __('Asal Sekolah / Madrasah') }}</label>
                        <input class="pub-input" id="previous_school" name="previous_school" type="text" value="{{ old('previous_school') }}">
                    </div>

                    <div class="pub-search-field">
                        <label class="pub-field-label" for="notes">{{ __('Catatan Tambahan (Opsional)') }}</label>
                        <textarea class="pub-input" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                    </div>

                    <div>
                        <button type="submit" class="pub-btn-primary">{{ __('Kirim Pendaftaran PPDB') }}</button>
                    </div>
                </form>
            </div>
        </section>
    @elseif (! $admission->is_open)
        <section class="pub-section">
            <div class="pub-empty-state" role="status">
                <h2 class="pub-empty-title">{{ __('Pendaftaran PPDB saat ini belum dibuka') }}</h2>
                <p class="pub-empty-copy">{{ __('Silakan pantau halaman ini atau hubungi panitia PPDB melalui kontak resmi lembaga untuk jadwal gelombang berikutnya.') }}</p>
            </div>
        </section>
    @endif
@endsection
