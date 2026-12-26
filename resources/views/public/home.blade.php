@extends('layouts.public')

@section('title', ($hero?->title ?: __('home.hero.title')) . ' · ' . setting('site_name'))
@section('description', $hero?->subtitle ?: __('home.hero.subtitle'))

@php
    $heroDescentFile = file_exists(public_path('videos/hero-descent-opt.mp4'))
        ? 'videos/hero-descent-opt.mp4'
        : (file_exists(public_path('videos/hero-descent-clean.mp4')) ? 'videos/hero-descent-clean.mp4' : null);
    $hasCleanDescent = $heroDescentFile !== null;
    $aerialPosterUrl = file_exists(public_path('videos/hero-aerial-poster.jpg'))
        ? asset('videos/hero-aerial-poster.jpg')
        : $hero?->imageUrl();
    $balcony4kUrl = file_exists(public_path('videos/hero-balcony-sharp.webp'))
        ? asset('videos/hero-balcony-sharp.webp')
        : (file_exists(public_path('videos/hero-balcony-4k.jpg'))
            ? asset('videos/hero-balcony-4k.jpg')
            : $hero?->imageUrl());
@endphp

@if ($aerialPosterUrl)
    @push('head')
        <link rel="preload" as="image" href="{{ $aerialPosterUrl }}" fetchpriority="high">
        @if ($balcony4kUrl && $balcony4kUrl !== $aerialPosterUrl)
            <link rel="preload" as="image" href="{{ $balcony4kUrl }}">
        @endif
    @endpush
@endif

@section('content')

{{-- ==================== HERO: ZOOM AÉREO AUTOMÁTICO → BALCÓN 4K + BUSCADOR ==================== --}}
<section data-parallax-scene
         x-data="{
             arrived: {{ $hasCleanDescent ? 'false' : 'true' }},
             uiReady: {{ $hasCleanDescent ? 'false' : 'true' }},
             fallbackTimer: null,
             init() {
                 @if ($hasCleanDescent)
                 if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                     this.arrived = true;
                     this.uiReady = true;
                     return;
                 }
                 this.fallbackTimer = setTimeout(() => {
                     if (!this.arrived) {
                         this.arrived = true;
                         this.uiReady = true;
                     }
                 }, 4200);
                 @endif
             },
             onEnded() {
                 clearTimeout(this.fallbackTimer);
                 this.arrived = true;
                 setTimeout(() => { this.uiReady = true; }, 180);
             },
             replay() {
                 const v = this.$refs.descentVideo;
                 if (!v) return;
                 clearTimeout(this.fallbackTimer);
                 this.arrived = false;
                 this.uiReady = false;
                 v.play().catch(() => { this.arrived = true; this.uiReady = true; });
             }
         }"
         class="relative flex min-h-[calc(100vh-5rem)] w-full flex-col items-center justify-center
                overflow-hidden bg-[#0b1522] px-margin-mobile pb-24 pt-6 text-center md:px-gutter md:py-16">

    {{-- Fondo: vuelo aéreo limpio de 3.8s → fundido a foto 4K nítida del balcón --}}
    <div data-hero-media class="pointer-events-none absolute inset-0 z-0 overflow-hidden bg-[#0b1522] will-change-transform">
        @if ($hasCleanDescent)
            <video x-ref="descentVideo"
                   autoplay
                   muted
                   playsinline
                   preload="auto"
                   poster="{{ $aerialPosterUrl }}"
                   @ended="onEnded()"
                   aria-hidden="true"
                   class="absolute inset-0 size-full transform-gpu object-cover object-center will-change-transform motion-reduce:hidden">
                <source src="{{ asset($heroDescentFile) }}" type="video/mp4">
            </video>

            {{-- Foto 4K nítida del balcón al terminar el descenso (y respaldo reduced-motion) --}}
            @if ($balcony4kUrl)
                <img src="{{ $balcony4kUrl }}" alt="" aria-hidden="true"
                     :class="arrived ? 'opacity-100' : 'opacity-0 motion-reduce:opacity-100'"
                     class="absolute inset-0 size-full object-cover object-center transition-opacity duration-500">
            @endif
        @elseif ($hero?->imageUrl())
            <div class="size-full bg-cover bg-center"
                 style="background-image: url('{{ $hero->imageUrl() }}')"
                 role="img" aria-label="{{ $hero->title }}"></div>
        @endif

        {{-- Velo suave de contraste que se asienta al terminar la animación --}}
        <div :class="uiReady ? 'opacity-100' : 'opacity-20 motion-reduce:opacity-100'"
             class="absolute inset-0 bg-gradient-to-b from-[#0b1522]/45 via-[#0b1522]/30 to-[#0b1522]/55 transition-opacity duration-1000"
             aria-hidden="true"></div>
    </div>

    {{-- Bloque central: Titular + Buscador cristalino con renderizado vectorial nítido (sin transform ni drop-shadow) --}}
    <div :class="uiReady ? 'opacity-100' : 'opacity-0 pointer-events-none motion-reduce:opacity-100 motion-reduce:pointer-events-auto'"
         class="relative z-30 mx-auto -mt-2 flex w-full max-w-container-max flex-col items-center
                transition-opacity duration-700 ease-out md:-mt-4">
        <h1 class="mb-2 max-w-4xl md:mb-3">
            <span class="block font-display text-[28px] leading-[1.12] font-bold tracking-tight
                         text-white [text-shadow:0_2px_22px_rgba(8,16,27,0.75)] sm:text-[46px] md:text-[54px]">
                {{ $hero?->title ?: __('home.hero.title') }}
            </span>
        </h1>

        <p class="mb-5 max-w-2xl font-body text-sm font-medium text-white [text-shadow:0_1px_14px_rgba(8,16,27,0.75)] sm:text-base md:mb-7 md:text-lg">
            {{ $hero?->subtitle ?: __('home.hero.subtitle') }}
        </p>

        <x-search-bar dark class="max-w-4xl" />
    </div>

    {{-- Botón discreto para repetir la llegada aérea (icono compacto en móvil, etiqueta en escritorio) --}}
    @if ($hasCleanDescent)
        <button type="button"
                x-show="arrived"
                x-cloak
                x-transition.opacity.duration.500ms
                @click="replay()"
                aria-label="Repetir llegada aérea"
                class="absolute bottom-5 left-4 z-10 inline-flex items-center justify-center gap-1.5 rounded-full
                       border border-white/25 bg-[#0b1522]/45 p-2 text-xs font-medium text-white/90
                       backdrop-blur-md transition-all hover:border-white/55 hover:bg-[#0b1522]/70 hover:text-white sm:bottom-6 sm:left-6 sm:px-3 sm:py-1.5">
            <span class="material-symbols-outlined text-[18px] sm:text-[16px]">replay</span>
            <span class="hidden sm:inline">Ver recorrido</span>
        </button>
    @endif

    {{-- Flecha clara hacia abajo para invitar a hacer scroll a Propiedades Destacadas --}}
    <a href="#destacadas"
       x-show="uiReady"
       x-cloak
       x-transition.opacity.duration.700ms
       aria-label="{{ __('home.featured.title') }}"
       class="absolute bottom-5 left-1/2 z-10 -translate-x-1/2 flex flex-col items-center gap-1
              text-white/90 transition-all hover:text-white">
        <span class="text-[11px] font-medium uppercase tracking-[0.18em] drop-shadow-sm">
            Explorar propiedades
        </span>
        <span class="flex size-9 items-center justify-center rounded-full border border-white/30
                     bg-[#0b1522]/45 shadow-md backdrop-blur-md">
            <span class="material-symbols-outlined animate-bounce text-[22px] leading-none">keyboard_arrow_down</span>
        </span>
    </a>
</section>

{{-- ==================== PROPIEDADES DESTACADAS ==================== --}}
@if ($featured->isNotEmpty())
    <section id="destacadas" class="mx-auto max-w-container-max px-margin-mobile py-xl md:px-gutter">
        <div class="mb-lg flex items-end justify-between">
            <div>
                <h2 class="mb-xs font-heading text-headline-md-mobile text-on-surface md:text-headline-md">
                    {{ $featuredSection?->title ?: __('home.featured.title') }}
                </h2>
                <p class="font-body text-body-md text-on-surface-variant">
                    {{ $featuredSection?->subtitle ?: __('home.featured.subtitle') }}
                </p>
            </div>

            <a href="{{ lroute('properties.index') }}"
               class="hidden items-center gap-base text-label-md text-secondary hover:underline md:flex">
                {{ __('common.actions.view_all') }}
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </a>
        </div>

        <div data-reveal-group="100"
             class="grid grid-cols-1 gap-gutter md:grid-cols-2 lg:grid-cols-3">
            @foreach ($featured as $index => $property)
                <x-property-card :property="$property" :eager="$index < 3" />
            @endforeach
        </div>

        <div class="mt-sm text-center md:hidden">
            <a href="{{ lroute('properties.index') }}"
               class="block w-full rounded-lg border border-outline py-sm text-label-md
                      text-on-surface transition-colors hover:bg-surface-container-low">
                {{ __('home.featured.view_all_mobile') }}
            </a>
        </div>
    </section>
@endif

{{-- ========================= ESTADÍSTICAS ========================= --}}
@if ($stats && $stats->extra_json)
    <section class="bg-surface-container-low py-lg">
        <div class="mx-auto max-w-container-max px-margin-mobile md:px-gutter">
            <dl data-reveal-group="80" class="grid grid-cols-2 gap-sm text-center md:grid-cols-4">
                @foreach ($stats->extra_json as $dato)
                    <div data-reveal class="rounded-xl bg-surface-container-lowest p-md ambient-shadow">
                        <dd class="font-heading text-headline-md-mobile text-secondary md:text-headline-md"
                            data-counter="{{ $dato['value'] ?? 0 }}">
                            {{ $dato['value'] ?? '' }}{{ $dato['suffix'] ?? '' }}
                        </dd>
                        <dt class="mt-base text-caption uppercase tracking-wider text-on-surface-variant">
                            {{ $dato['label_'.current_locale()] ?? $dato['label_es'] ?? '' }}
                        </dt>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif

{{-- ======================== INVERSIÓN ======================== --}}
@if ($investment->isNotEmpty())
    <section class="mx-auto max-w-container-max px-margin-mobile py-xl md:px-gutter">
        <div class="mb-lg">
            <h2 class="mb-xs font-heading text-headline-md-mobile text-on-surface md:text-headline-md">
                {{ $investmentSection?->title ?: __('home.investment.title') }}
            </h2>
            <p class="font-body text-body-md text-on-surface-variant">
                {{ $investmentSection?->subtitle ?: __('home.investment.subtitle') }}
            </p>
        </div>

        <div data-reveal-group="100"
             class="grid grid-cols-1 gap-gutter md:grid-cols-2 lg:grid-cols-3">
            @foreach ($investment as $property)
                <x-property-card :property="$property" />
            @endforeach
        </div>

        <div class="mt-md text-center">
            <a href="{{ lroute('invest.index') }}"
               class="inline-flex items-center gap-xs rounded-lg border border-primary px-md py-xs
                      text-label-md text-primary transition-colors hover:bg-surface-container-low">
                <span class="material-symbols-outlined text-[18px]">trending_up</span>
                {{ $investmentSection?->button_text ?: __('common.nav.invest') }}
            </a>
        </div>
    </section>
@endif

{{-- ========================= CTA FINAL ========================= --}}
@if ($finalCta)
    <section class="bg-primary-container py-xl">
        <div class="mx-auto max-w-container-max px-margin-mobile text-center md:px-gutter">
            <h2 class="mb-xs font-heading text-headline-md-mobile text-on-secondary-container md:text-headline-md">
                {{ $finalCta->title }}
            </h2>

            @if ($finalCta->subtitle)
                <p class="mx-auto mb-md max-w-2xl text-body-lg text-on-primary-container">
                    {{ $finalCta->subtitle }}
                </p>
            @endif

            <div class="flex flex-col items-center justify-center gap-sm sm:flex-row">
                <a href="{{ $finalCta->button_url ?: lroute('contact.index') }}"
                   data-touch-target
                   class="flex w-full items-center justify-center gap-xs rounded-lg
                          bg-surface-container-lowest px-md py-xs text-label-md font-semibold
                          text-on-surface transition-all hover-lift sm:w-auto">
                    <span class="material-symbols-outlined text-[20px]">mail</span>
                    {{ $finalCta->button_text ?: __('common.actions.contact_us') }}
                </a>

                @if ($enlaceWhatsapp = whatsapp()->generalLink())
                    <a href="{{ $enlaceWhatsapp }}" target="_blank" rel="noopener noreferrer"
                       data-touch-target
                       class="flex w-full items-center justify-center gap-xs rounded-lg bg-whatsapp
                              px-md py-xs text-label-md font-semibold text-white
                              transition-transform hover:scale-105 sm:w-auto">
                        <span class="material-symbols-outlined text-[20px]">chat</span>
                        {{ __('common.actions.whatsapp') }}
                    </a>
                @endif
            </div>
        </div>
    </section>
@endif

@endsection
