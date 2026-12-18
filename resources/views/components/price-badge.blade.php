@php
    use App\Support\PriceBadge;
    $badge = PriceBadge::current();
@endphp
<span data-price-badge style="
    display:inline-block; max-width:100%; overflow-wrap:anywhere; text-align:center;
    background:linear-gradient(115deg, {{ PriceBadge::readable($badge['start']) }}, {{ PriceBadge::readable($badge['end']) }});
    border-radius:{{ PriceBadge::SHAPES[$badge['shape']] }};
    padding:{{ PriceBadge::SIZES[$badge['size']] }};
    color:#fff; font-size:{{ $badge['font'] / 16 }}rem; font-weight:600; line-height:1.3;
    font-variant-numeric:tabular-nums; box-shadow:0 3px 10px #111a3138, inset 0 0 0 1px #ffffff26">
    {{ $slot }}
</span>
