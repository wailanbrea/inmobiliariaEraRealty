@props(['id', 'value' => '', 'hero' => false])

<div x-data="propertySearch" data-suggestions="{{ lroute('properties.suggestions') }}"
     @click.outside="close()" @focusout="if (!$el.contains($event.relatedTarget)) close()"
     @property-filters-clear.window="close()">
    <label for="{{ $id }}" @class(['mb-base block text-caption text-on-surface-variant', 'uppercase tracking-wider font-semibold' => $hero])>
        {{ __('properties.filters.search') }}
    </label>
    <div class="relative">
        <span aria-hidden="true" class="material-symbols-outlined pointer-events-none absolute left-sm top-1/2 -translate-y-1/2 text-on-surface-variant">search</span>
        <input id="{{ $id }}" x-ref="input" type="search" name="q" value="{{ $value }}" maxlength="160"
               role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-options" autocomplete="off"
               :aria-expanded="open" :aria-activedescendant="active >= 0 ? '{{ $id }}-option-' + active : null"
               placeholder="{{ __('properties.filters.search_placeholder') }}" title="{{ __('properties.filters.search_help') }}"
               enterkeyhint="search" @input="schedule()" @focus="schedule()" @keydown="keys($event)"
               @class(['w-full rounded-lg border border-outline-variant pl-12 pr-sm text-on-surface focus:border-secondary focus:ring-1 focus:ring-secondary',
                       'h-14 bg-surface-container-lowest text-body-lg' => $hero, 'bg-surface-container-low py-xs text-body-md' => !$hero])>
        <div x-show="open" x-cloak @mousedown.prevent
             class="absolute left-0 top-full z-50 mt-xs w-full min-w-[min(21rem,75vw)] overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest text-left text-on-surface shadow-xl">
            <p role="status" x-show="items[0]?.notice" x-text="items[0]?.notice"
               class="bg-surface-container px-sm py-xs text-label-md font-semibold"></p>
            <ul id="{{ $id }}-options" role="listbox" aria-label="{{ __('properties.filters.suggestions') }}"
                class="max-h-[35vh] overflow-y-auto" data-lenis-prevent>
                <template x-for="(item, i) in items" :key="item.url">
                    <li role="option" :id="'{{ $id }}-option-' + i" :aria-selected="active === i"
                        @click="choose(i)" @mouseenter="active = i"
                        :class="{ 'bg-surface-container': active === i }"
                        class="flex cursor-pointer items-center gap-xs px-sm py-xs">
                        <template x-if="item.image">
                            <img :src="item.image" alt="" width="72" height="48" class="h-12 w-[72px] shrink-0 rounded-lg object-cover">
                        </template>
                        <div class="min-w-0">
                            <p class="truncate text-label-md font-semibold" x-text="item.title"></p>
                            <p class="truncate text-caption text-on-surface-variant" x-text="item.location"></p>
                            <p class="text-label-md font-semibold text-secondary" x-text="item.price"></p>
                        </div>
                    </li>
                </template>
            </ul>
            <p x-show="!items.length" role="status" class="p-sm text-body-md">{{ __('properties.filters.no_suggestions') }}</p>
            <button x-show="items.length" type="submit" @click="close()" class="min-h-11 w-full border-t border-outline-variant px-sm text-label-md font-semibold text-secondary">
                {{ __('properties.filters.see_all') }} →
            </button>
        </div>
    </div>
</div>
