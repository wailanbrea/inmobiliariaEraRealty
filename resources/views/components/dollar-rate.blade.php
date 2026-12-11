@props(['rate'])

<div class="inline-flex items-center gap-xs rounded-lg bg-secondary-fixed/75 py-1.5 pl-xs pr-3">
    <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-full bg-secondary-fixed-dim/45 font-bold text-on-secondary-fixed-variant">$</span>
    <div class="flex flex-col gap-0.5 whitespace-nowrap">
        <span class="text-[10px]/[13px] font-semibold uppercase tracking-wider text-on-secondary-fixed-variant">{{ __('common.nav.dollar_rate') }}</span>
        <span class="text-[15px]/[18px] font-bold tabular-nums text-primary-container"><span class="sr-only">US$1 = </span>RD$ {{ number_format($rate, 2, '.', ',') }}</span>
    </div>
</div>
