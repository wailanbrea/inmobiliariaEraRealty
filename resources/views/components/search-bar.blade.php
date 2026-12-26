@props(['types' => null, 'provinces' => null, 'sectors' => null, 'glass' => true, 'dark' => false])

@php
    $types ??= \App\Modules\PropertyTypes\Models\PropertyType::active()->get();
    $provinces ??= \App\Modules\Locations\Models\Province::active()
        ->whereHas('properties', fn ($q) => $q->published())
        ->get();
    $sectors ??= \App\Modules\Locations\Models\Sector::active()->with('city.province')->get();
    $cities ??= \App\Modules\Locations\Models\City::active()->with('province')->get();

    $operationTabs = [
        ['value' => 'sale', 'label' => __('home.search.buy')],
        ['value' => 'rent', 'label' => __('home.search.rent')],
        ['value' => 'investment', 'label' => __('home.search.invest')],
    ];

    $typeOptions = collect([['value' => '', 'label' => __('home.search.any')]])
        ->merge($types->map(fn ($type) => [
            'value' => $type->slug,
            'label' => $type->name,
        ]))
        ->values();

    $provinceOptions = collect([['value' => '', 'label' => __('home.search.anywhere')]])
        ->merge($provinces->map(fn ($province) => [
            'value' => $province->slug,
            'label' => $province->name,
        ]))
        ->values();

    $cityOptions = collect([['value' => '', 'label' => __('home.search.anywhere')]])
        ->merge($cities->map(fn ($city) => [
            'value' => $city->slug,
            'label' => $city->name.($city->province ? ', '.$city->province->name : ''),
            'province' => $city->province?->slug,
        ]))
        ->values();

    $sectorOptions = collect([['value' => '', 'label' => __('home.search.anywhere')]])
        ->merge($sectors->map(fn ($sector) => [
            'value' => (string) $sector->id,
            'label' => $sector->name,
            'city' => $sector->city?->slug,
            'province' => $sector->city?->province?->slug,
        ]))
        ->values();

    $primaryFilters = [
        [
            'id' => 's-tipo',
            'name' => 'tipo',
            'label' => __('home.search.type'),
            'value' => request('tipo', ''),
            'options' => $typeOptions,
        ],
        [
            'id' => 's-provincia',
            'name' => 'provincia',
            'label' => __('home.search.location'),
            'value' => request('provincia', ''),
            'options' => $provinceOptions,
        ],
    ];

    $advancedFilters = [
        [
            'id' => 's-zona',
            'name' => 'ciudad',
            'label' => __('properties.filters.zona'),
            'value' => request('ciudad', ''),
            'options' => $cityOptions,
        ],
        [
            'id' => 's-sector',
            'name' => 'sector',
            'label' => __('properties.filters.sector'),
            'value' => request('sector', ''),
            'options' => $sectorOptions,
        ],
    ];

    $trigger = $dark
        ? 'flex h-11 w-full items-center justify-between rounded-lg border border-white/25 bg-white/10
           px-3.5 text-left text-sm text-white backdrop-blur-md outline-none transition hover:border-white/40 hover:bg-white/15
           focus:border-[#28b7cc] focus:bg-white/15 focus:ring-1 focus:ring-[#28b7cc]'
        : 'flex h-11 w-full items-center justify-between rounded-lg border border-white/60 bg-white/60
           px-3.5 text-left text-sm text-on-surface backdrop-blur-md outline-none transition hover:bg-white/75
           focus:border-secondary focus:bg-white/85 focus:ring-1 focus:ring-secondary';
@endphp

<form method="GET" action="{{ lroute('properties.index') }}"
      x-data="{
          operation: @js(request('operacion', '')),
          showAdvanced: @js(filled(request('ciudad')) || filled(request('sector'))),
          toggleOperation(val) {
              this.operation = (this.operation === val) ? '' : val;
          }
      }"
      {{ $attributes->merge(['class' => $dark
          ? 'w-full rounded-2xl border border-white/25 bg-[#0a1421]/72 p-4 text-left shadow-[0_20px_50px_rgba(0,0,0,0.45)] backdrop-blur-sm md:px-6 md:py-5'
          : ($glass
              ? 'w-full rounded-2xl border border-white/55 bg-white/55 p-4 text-left shadow-[0_18px_45px_rgba(15,23,42,0.16)] backdrop-blur-xl md:px-6 md:py-5'
              : 'bg-surface-container-lowest w-full rounded-xl p-sm text-left ambient-shadow md:p-md')]) }}>

    <input type="hidden" name="operacion" :value="operation">

    {{-- Tabs de operacion + boton discreto de zona/sector --}}
    <div @class([
        'mb-3.5 flex items-center justify-between gap-2 border-b pb-2.5 md:mb-4',
        'border-white/10' => $dark,
        'border-outline-variant/40' => ! $dark,
    ])>
        <div class="flex items-center gap-3.5 sm:gap-5" role="tablist" aria-label="{{ __('home.search.operation') }}">
            @foreach ($operationTabs as $tab)
                <button type="button"
                        role="tab"
                        :aria-selected="(operation === @js($tab['value'])).toString()"
                        @click="toggleOperation(@js($tab['value']))"
                        class="relative pb-1.5 text-xs font-medium transition-colors sm:text-sm"
                        :class="operation === @js($tab['value'])
                            ? '{{ $dark ? 'text-white font-semibold' : 'text-secondary font-semibold' }}'
                            : '{{ $dark ? 'text-white/80 hover:text-white' : 'text-on-surface-variant hover:text-on-surface' }}'">
                    {{ $tab['label'] }}
                    <span x-show="operation === @js($tab['value'])"
                          x-cloak
                          class="absolute inset-x-0 -bottom-[11px] h-0.5 rounded-full bg-[#28b7cc]"></span>
                </button>
            @endforeach
        </div>

        <button type="button"
                @click="showAdvanced = !showAdvanced"
                @class([
                    'inline-flex items-center gap-1 text-xs font-medium transition-colors',
                    'text-white/55 hover:text-[#6dd3e4]' => $dark,
                    'text-on-surface-variant hover:text-secondary' => ! $dark,
                ])>
            <span class="material-symbols-outlined text-[16px]" x-text="showAdvanced ? 'remove' : 'tune'">tune</span>
            <span>{{ __('home.search.more_filters') }}</span>
        </button>
    </div>

    {{-- Fila principal: Busqueda libre + Tipo + Ubicacion + Buscar (2 columnas compactas en móvil) --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-12 md:items-end">
        <div class="col-span-2 min-w-0 md:col-span-5">
            <x-property-search id="s-q" :value="request()->string('q')->toString()" :hero="! $dark" :dark="$dark" />
        </div>

        @foreach ($primaryFilters as $filter)
            <div class="col-span-1 min-w-0 {{ $loop->first ? 'md:col-span-2' : 'md:col-span-3' }}"
                 x-data="{
                     open: false,
                     name: @js($filter['name']),
                     value: @js($filter['value']),
                     allOptions: @js($filter['options']),
                     get options() { return this.allOptions; },
                     get selectedLabel() {
                         return this.options.find((option) => option.value === this.value)?.label ?? this.options[0].label;
                     },
                     choose(option) {
                         this.value = option.value;
                         this.open = false;
                         if (this.name === 'provincia') {
                             window.dispatchEvent(new CustomEvent('hero-location-changed', {
                                 detail: { name: this.name },
                             }));
                         }
                     },
                 }"
                 @keydown.escape.window="open = false">
                <label for="{{ $filter['id'] }}-button"
                       @class([
                           'mb-1.5 block text-left text-[11px] font-semibold uppercase tracking-[0.12em]',
                           'text-white/80' => $dark,
                           'text-on-surface-variant' => ! $dark,
                       ])>
                    {{ $filter['label'] }}
                </label>
                <div class="relative">
                    <input id="{{ $filter['id'] }}" type="hidden" name="{{ $filter['name'] }}"
                           data-hero-filter="{{ $filter['name'] }}" :value="value">

                    <button id="{{ $filter['id'] }}-button"
                            type="button"
                            class="{{ $trigger }}"
                            data-filter-trigger="{{ $filter['name'] }}"
                            aria-haspopup="listbox"
                            :aria-expanded="open.toString()"
                            @click="open = !open">
                        <span class="truncate" x-text="selectedLabel"></span>
                        <span @class([
                                  'material-symbols-outlined shrink-0 text-[20px] transition-transform',
                                  'text-white/50' => $dark,
                                  'text-on-surface-variant' => ! $dark,
                              ])
                              :class="{ 'rotate-180': open }">expand_more</span>
                    </button>

                    <div x-cloak
                         x-show="open"
                         @click.outside="open = false"
                         data-filter-menu="{{ $filter['name'] }}"
                         data-lenis-prevent
                         @class([
                             'absolute left-0 top-full z-50 mt-2 max-h-48 min-w-full overflow-y-auto rounded-xl border py-1.5 shadow-[0_20px_48px_rgba(0,0,0,0.55)] [scrollbar-width:thin] sm:min-w-[220px]',
                             'border-white/20 bg-[#0d1929] text-white [scrollbar-color:rgba(255,255,255,0.28)_transparent]' => $dark,
                             'border-outline-variant bg-surface-container-lowest text-on-surface' => ! $dark,
                         ])
                         role="listbox"
                         aria-labelledby="{{ $filter['id'] }}-button">
                        <template x-for="option in options" :key="option.value">
                            <button type="button"
                                    @class([
                                        'flex min-h-10 w-full items-center justify-between gap-2 px-4 py-2 text-left text-sm transition-colors',
                                        'text-white/90 hover:bg-white/10 focus:bg-white/10' => $dark,
                                        'text-on-surface hover:bg-surface-container focus:bg-surface-container' => ! $dark,
                                    ])
                                    :class="{ '{{ $dark ? 'bg-[#1692aa]/30 text-[#7fe0ee] font-semibold' : 'bg-secondary-fixed text-on-secondary-fixed font-semibold' }}': option.value === value }"
                                    :aria-selected="(option.value === value).toString()"
                                    x-bind:data-filter-option="option.value"
                                    role="option"
                                    @click="choose(option)">
                                <span class="whitespace-nowrap" x-text="option.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="col-span-2 min-w-0 md:col-span-2">
            <button type="submit"
                    title="{{ __('properties.filters.search_help') }}"
                    @class([
                        'flex h-11 w-full items-center justify-center gap-2 rounded-lg px-4 text-sm font-semibold shadow-lg transition-all',
                        'bg-[#1692aa] text-white shadow-[#1692aa]/25 hover:bg-[#19a5bf]' => $dark,
                        'bg-primary text-on-primary shadow-primary/20 hover:bg-primary-container' => ! $dark,
                    ])>
                <span class="material-symbols-outlined text-[19px]">search</span>
                {{ __('common.actions.search') }}
            </button>
        </div>
    </div>

    {{-- Filtros avanzados opcionales: Lugar y Sector (encadenados a Provincia) --}}
    <div x-show="showAdvanced" x-cloak
         class="mt-3 grid grid-cols-1 gap-3 border-t pt-3 md:grid-cols-2 {{ $dark ? 'border-white/10' : 'border-outline-variant/40' }}">
        @foreach ($advancedFilters as $filter)
            <div class="min-w-0"
                 x-data="{
                     open: false,
                     name: @js($filter['name']),
                     value: @js($filter['value']),
                     allOptions: @js($filter['options']),
                     get options() {
                         const province = document.querySelector('[data-hero-filter=provincia]')?.value ?? '';
                         const city = document.querySelector('[data-hero-filter=ciudad]')?.value ?? '';

                         if (this.name === 'ciudad') {
                             return this.allOptions.filter((option) => !province || !option.province || option.province === province);
                         }

                         if (this.name === 'sector') {
                             return this.allOptions.filter((option) => !option.value
                                 ? true
                                 : (city ? option.city === city : (!province || option.province === province)));
                         }

                         return this.allOptions;
                     },
                     get selectedLabel() {
                         return this.options.find((option) => option.value === this.value)?.label ?? this.options[0].label;
                     },
                     choose(option) {
                         this.value = option.value;
                         this.open = false;
                         if (this.name === 'ciudad') {
                             window.dispatchEvent(new CustomEvent('hero-location-changed', {
                                 detail: { name: this.name },
                             }));
                         }
                     },
                     resetFromParent(event) {
                         if ((event.detail.name === 'provincia' && ['ciudad', 'sector'].includes(this.name))
                             || (event.detail.name === 'ciudad' && this.name === 'sector')) {
                             this.value = '';
                             this.open = false;
                         }
                     },
                 }"
                 @hero-location-changed.window="resetFromParent($event)"
                 @keydown.escape.window="open = false">
                <label for="{{ $filter['id'] }}-button"
                       @class([
                           'mb-1.5 block text-left text-[11px] font-semibold uppercase tracking-[0.12em]',
                           'text-white/80' => $dark,
                           'text-on-surface-variant' => ! $dark,
                       ])>
                    {{ $filter['label'] }}
                </label>
                <div class="relative">
                    <input id="{{ $filter['id'] }}" type="hidden" name="{{ $filter['name'] }}"
                           data-hero-filter="{{ $filter['name'] }}" :value="value">

                    <button id="{{ $filter['id'] }}-button"
                            type="button"
                            class="{{ $trigger }}"
                            data-filter-trigger="{{ $filter['name'] }}"
                            aria-haspopup="listbox"
                            :aria-expanded="open.toString()"
                            @click="open = !open">
                        <span class="truncate" x-text="selectedLabel"></span>
                        <span @class([
                                  'material-symbols-outlined shrink-0 text-[20px] transition-transform',
                                  'text-white/50' => $dark,
                                  'text-on-surface-variant' => ! $dark,
                              ])
                              :class="{ 'rotate-180': open }">expand_more</span>
                    </button>

                    <div x-cloak
                         x-show="open"
                         @click.outside="open = false"
                         data-filter-menu="{{ $filter['name'] }}"
                         data-lenis-prevent
                         @class([
                             'absolute left-0 top-full z-50 mt-2 max-h-48 min-w-full overflow-y-auto rounded-xl border py-1.5 shadow-[0_20px_48px_rgba(0,0,0,0.55)] [scrollbar-width:thin] sm:min-w-[220px]',
                             'border-white/20 bg-[#0d1929] text-white [scrollbar-color:rgba(255,255,255,0.28)_transparent]' => $dark,
                             'border-outline-variant bg-surface-container-lowest text-on-surface' => ! $dark,
                         ])
                         role="listbox"
                         aria-labelledby="{{ $filter['id'] }}-button">
                        <template x-for="option in options" :key="option.value">
                            <button type="button"
                                    @class([
                                        'flex min-h-10 w-full items-center justify-between gap-2 px-4 py-2 text-left text-sm transition-colors',
                                        'text-white/90 hover:bg-white/10 focus:bg-white/10' => $dark,
                                        'text-on-surface hover:bg-surface-container focus:bg-surface-container' => ! $dark,
                                    ])
                                    :class="{ '{{ $dark ? 'bg-[#1692aa]/30 text-[#7fe0ee] font-semibold' : 'bg-secondary-fixed text-on-secondary-fixed font-semibold' }}': option.value === value }"
                                    :aria-selected="(option.value === value).toString()"
                                    x-bind:data-filter-option="option.value"
                                    role="option"
                                    @click="choose(option)">
                                <span class="whitespace-nowrap" x-text="option.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</form>
