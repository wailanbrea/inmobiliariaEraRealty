@props(['rate', 'label', 'navy' => false])

<div @class([
    'inline-flex items-stretch overflow-hidden rounded-lg border-2',
    'border-primary bg-primary text-on-primary' => $navy,
    'border-secondary-container bg-surface-container-lowest text-on-secondary-fixed-variant' => ! $navy,
])>
    <span aria-hidden="true" @class([
        'grid shrink-0 place-items-center pl-xs',
        'bg-secondary-container pr-xs' => ! $navy,
    ])>
        <span @class([
            'grid size-6 place-items-center rounded-full bg-surface-container-lowest font-bold',
            'text-primary ring-2 ring-secondary-container' => $navy,
        ])>$</span>
    </span>
    <div class="flex flex-col gap-0.5 whitespace-nowrap px-2.5 py-1">
        <span class="text-xs/4 font-semibold">{{ $label }}</span>
        <span class="text-[17px]/5 font-bold tabular-nums">
            @if ($rate > 0)
                <span class="sr-only">US$1 = </span>RD$ {{ number_format($rate, 2, '.', ',') }}
            @else
                —
            @endif
        </span>
    </div>
</div>
