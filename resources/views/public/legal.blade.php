@extends('layouts.public')

@section('title', __("legal.$document.title") . ' · ' . config('app.name'))

@section('content')
@php($related = $document === 'privacy' ? 'terms' : 'privacy')
<article class="mx-auto max-w-3xl px-margin-mobile py-xl md:px-gutter">
    <a href="{{ lroute('home') }}" class="text-label-md text-secondary hover:underline">
        <span aria-hidden="true">←</span> {{ __('common.nav.home') }}
    </a>
    <h1 class="mt-md font-heading text-headline-md-mobile text-on-surface md:text-headline-md">
        {{ __("legal.$document.title") }}
    </h1>
    <p class="mt-xs text-caption text-on-surface-variant">
        ERA Realty RD · <time datetime="2026-12-15">{{ __('legal.updated') }}</time>
    </p>
    <p class="mt-md text-body-lg text-on-surface">{{ __("legal.$document.intro") }}</p>
    @foreach (__("legal.$document.sections") as $heading => $paragraphs)
        <section class="mt-md">
            <h2 class="font-heading text-title-lg text-on-surface">{{ $heading }}</h2>
            @foreach ($paragraphs as $paragraph)
                <p class="mt-xs text-body-md text-on-surface-variant">{{ $paragraph }}</p>
            @endforeach
        </section>
    @endforeach
    @if ($document === 'privacy')
        <p class="mt-sm text-body-md">
            <a class="text-secondary underline" href="https://myaccount.google.com/connections">{{ __('legal.revoke') }}</a>
        </p>
        <p class="mt-xs text-body-md">
            <a class="text-secondary underline" href="https://developers.google.com/terms/api-services-user-data-policy">{{ __('legal.google_policy') }}</a>
        </p>
    @endif
    <section class="mt-md rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md">
        <h2 class="font-heading text-title-lg">{{ __('legal.contact') }}</h2>
        <p class="mt-xs text-body-md">{{ __("legal.$document.contact") }}</p>
        <a href="mailto:info@erarealtyrd.com" class="text-secondary underline">info@erarealtyrd.com</a>
    </section>
    <a class="mt-md inline-flex text-secondary underline" href="{{ lroute($related) }}">{{ __("legal.$related.title") }}</a>
</article>
@endsection
