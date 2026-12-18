@php
    use App\Support\PriceBadge;
    $badge = PriceBadge::investment();
@endphp
<span data-investment-badge class="min-w-0 truncate text-caption font-bold uppercase tracking-wider shadow-sm"
      title="{{ __('property.labels.investment') }}"
      style="background:{{ PriceBadge::gradient($badge) }};color:{{ $badge['text'] }};
             border-radius:{{ PriceBadge::SHAPES[$badge['shape']] }};padding:{{ PriceBadge::AVAILABLE_SIZES[$badge['size']] }};
             font-size:{{ $badge['font'] }}px;line-height:{{ $badge['font'] + 4 }}px">
    {{ __('property.labels.investment_short') }}
</span>
