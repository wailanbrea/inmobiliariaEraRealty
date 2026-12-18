@props(['status', 'size' => 'sm'])

{{--
    Chip de estado. Forma de píldora completa para distinguirlo de los botones,
    como pide DESIGN.md. Los colores salen de los tokens status-*.
--}}
@php
    $clases = $size === 'lg'
        ? 'px-sm py-1 text-label-md'
        : 'px-xs py-0.5 text-caption';
@endphp

@if ($status === \App\Enums\PropertyStatus::Available)
    @php
        $badge = \App\Support\PriceBadge::available();
        $sizes = $size === 'lg' ? \App\Support\PriceBadge::DETAIL_SIZES : \App\Support\PriceBadge::AVAILABLE_SIZES;
        $font = $badge['font'] + ($size === 'lg' ? 2 : 0);
    @endphp
    <span data-available-badge {{ $attributes->merge(['class' => "inline-flex items-center font-bold uppercase tracking-wider text-white {$clases}"]) }}
          style="background:linear-gradient(115deg, {{ \App\Support\PriceBadge::readable($badge['start']) }}, {{ \App\Support\PriceBadge::readable($badge['end']) }});
                 border-radius:{{ \App\Support\PriceBadge::SHAPES[$badge['shape']] }};
                 padding:{{ $sizes[$badge['size']] }}; font-size:{{ $font }}px; line-height:{{ $font + ($size === 'lg' ? 6 : 4) }}px;
                 box-shadow:0 3px 10px #111a3138, inset 0 0 0 1px #ffffff26">
        {{ $status->label() }}
    </span>
@else
<span {{ $attributes->merge([
        'class' => "inline-flex items-center rounded-full font-bold uppercase tracking-wider
                    text-white shadow-sm {$clases}",
    ]) }}
      style="background-color: var(--color-{{ $status->color() }})">
    {{ $status->label() }}
</span>
@endif
