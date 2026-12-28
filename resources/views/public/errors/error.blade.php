@php
    $errorTitle = match ($status) {
        403 => __('Access denied'),
        404 => __('Page not found'),
        503 => __('Temporarily unavailable'),
        default => __('Something went wrong'),
    };
    $errorDescription = match ($status) {
        403 => __('Your account does not have permission to open this page.'),
        404 => __('The page you are looking for does not exist or has moved.'),
        default => __('Please try again later.'),
    };
    $title = $errorTitle;
    $description = $errorDescription;
    $robots = 'noindex, nofollow';
@endphp

@extends('public.layouts.app')

@section('content')
    <section class="pub-error-wrap" aria-labelledby="error-heading">
        <p class="pub-error-code">{{ $status }}</p>
        <h1 id="error-heading" class="pub-title">{{ $errorTitle }}</h1>
        <p class="pub-lead">{{ $errorDescription }}</p>

        <div class="pub-actions" style="margin-top: 1.5rem;">
            <a class="pub-btn-primary" href="{{ route('home') }}">{{ __('Return to Home') }}</a>
        </div>
    </section>
@endsection
