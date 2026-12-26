@props(['id', 'value' => '', 'hero' => false, 'dark' => false])

<div x-data="propertySearch" data-suggestions="{{ lroute('properties.suggestions') }}"
     @click.outside="close()" @focusout="if (!$el.contains($event.relatedTarget)) close()"
     @property-filters-clear.window="close()">
    <label for="{{ $id }}"
           @class([
               'mb-1.5 block text-left text-[11px] font-semibold uppercase tracking-[0.12em]',
               'text-white/80' => $dark,
               'text-on-surface-variant' => ! $dark && $hero,
               'text-caption normal-case tracking-normal font-normal text-on-surface-variant' => ! $dark && ! $hero,
           ])>
        {{ __('properties.filters.search') }}
    </label>
    <div class="relative">
        <span aria-hidden="true"
              @class([
                  'material-symbols-outlined pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[20px]',
                  'text-white/45' => $dark,
                  'text-on-surface-variant' => ! $dark,
              ])>search</span>
        <input id="{{ $id }}" x-ref="input" type="search" name="q" value="{{ $value }}" maxlength="160"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-options" autocomplete="off"
               :aria-expanded="open" :aria-activedescendant="active >= 0 ? '{{ $id }}-option-' + active : null"
               placeholder="{{ __('properties.filters.search_placeholder') }}" title="{{ __('properties.filters.search_help') }}"
               enterkeyhint="search" @input="schedule()" @focus="schedule()" @keydown="keys($event)"
               @class([
                   'w-full rounded-lg border pl-10 pr-sm outline-none transition',
                   'h-11 border-white/25 bg-white/10 text-sm text-white placeholder:text-white/60 backdrop-blur-md focus:border-[#28b7cc] focus:bg-white/15 focus:ring-1 focus:ring-[#28b7cc]' => $dark,
                   'h-11 border-white/60 bg-white/60 text-sm text-on-surface placeholder:text-on-surface-variant/80 backdrop-blur-md focus:border-secondary focus:bg-white/85 focus:ring-1 focus:ring-secondary' => ! $dark && $hero,
                   'border-outline-variant bg-surface-container-low py-xs pl-12 text-body-md text-on-surface focus:border-secondary focus:ring-1 focus:ring-secondary' => ! $dark && ! $hero,
               ])>
        <div x-show="open" x-cloak @mousedown.prevent
             @class([
                 'absolute left-0 top-full z-50 mt-xs w-full min-w-[min(21rem,75vw)] overflow-hidden rounded-xl border text-left shadow-2xl',
                 'border-white/15 bg-[#0f1d2e] text-white' => $dark,
                 'border-outline-variant bg-surface-container-lowest text-on-surface' => ! $dark,
             ])>
            <p role="status" x-show="items[0]?.notice" x-text="items[0]?.notice"
               @class([
                   'px-sm py-xs text-label-md font-semibold',
                   'bg-white/5 text-white/80' => $dark,
                   'bg-surface-container' => ! $dark,
               ])></p>
            <ul id="{{ $id }}-options" role="listbox" aria-label="{{ __('properties.filters.suggestions') }}"
                class="max-h-[35vh] overflow-y-auto" data-lenis-prevent>
                <template x-for="(item, i) in items" :key="item.url">
                    <li role="option" :id="'{{ $id }}-option-' + i" :aria-selected="active === i"
                        @click="choose(i)" @mouseenter="active = i"
                        :class="{ '{{ $dark ? 'bg-white/10' : 'bg-surface-container' }}': active === i }"
                        class="flex cursor-pointer items-center gap-xs px-sm py-xs">
                        <template x-if="item.image">
                            <img :src="item.image" alt="" width="72" height="48" class="h-12 w-[72px] shrink-0 rounded-lg object-cover">
                        </template>
                        <div class="min-w-0">
                            <p class="truncate text-label-md font-semibold" x-text="item.title"></p>
                            <p @class(['truncate text-caption', 'text-white/60' => $dark, 'text-on-surface-variant' => ! $dark]) x-text="item.location"></p>
                            <p @class(['text-label-md font-semibold', 'text-[#6dd3e4]' => $dark, 'text-secondary' => ! $dark]) x-text="item.price"></p>
                        </div>
                    </li>
                </template>
            </ul>
            <p x-show="!items.length" role="status" class="p-sm text-body-md">{{ __('properties.filters.no_suggestions') }}</p>
            <button x-show="items.length" type="submit" @click="close()"
                    @class([
                        'min-h-11 w-full border-t px-sm text-label-md font-semibold',
                        'border-white/10 text-[#6dd3e4] hover:bg-white/5' => $dark,
                        'border-outline-variant text-secondary' => ! $dark,
                    ])>
                {{ __('properties.filters.see_all') }} →
            </button>
        </div>
    </div>
</div>
