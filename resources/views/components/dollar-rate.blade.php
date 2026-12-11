@props(['rate'])

<div class="inline-flex items-stretch overflow-hidden rounded-lg border-2 border-secondary-container bg-surface-container-lowest text-on-secondary-fixed-variant">
    <span aria-hidden="true" class="grid shrink-0 place-items-center bg-secondary-container px-xs">
        <span class="grid size-6 place-items-center rounded-full bg-surface-container-lowest font-bold">$</span>
    </span>
    <div class="flex flex-col gap-0.5 whitespace-nowrap px-2.5 py-1">
        <span class="text-xs/4 font-semibold">{{ __('common.nav.dollar_rate') }}</span>
        <span class="text-[17px]/5 font-bold tabular-nums"><span class="sr-only">US$1 = </span>RD$ {{ number_format($rate, 2, '.', ',') }}</span>
    </div>
</div>
