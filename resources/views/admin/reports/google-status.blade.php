<span class="inline-flex items-center gap-xs">
    @if ($connected && empty($error))
        <svg aria-hidden="true" width="12" height="12" viewBox="0 0 12 12">
            <circle cx="6" cy="6" r="6" fill="#16a34a" />
        </svg>
    @else
        <span aria-hidden="true" class="material-symbols-outlined text-[18px]">{{ $connected ? 'warning' : 'link_off' }}</span>
    @endif
    {{ $googleStatus }}
</span>
