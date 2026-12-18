@props(['property', 'eager' => false, 'compare' => true])

{{--
    Tarjeta de propiedad — la pieza central del diseño.
    Traducida de inicio_era_realty_rd/code.html: radio 12px, sombra ambiental,
    imagen con zoom al hover, precio superpuesto abajo a la derecha y chip de
    estado arriba a la izquierda.
--}}
{{--
    Una propiedad sin NINGUNA traducción no tiene slug, y construir su enlace
    lanza UrlGenerationException: eso tumbaba la portada entera con un 500 por
    una sola fila incompleta.

    translated() ya cae al idioma por defecto, así que esto solo ocurre si la
    propiedad se creó fuera del formulario del panel. Aun así se omite la
    tarjeta en lugar de dejar caer la página: el resto del listado vale más
    que esa ficha.
--}}
@if ($property->slug !== null)
@php
    $imagen = $property->mainImage;
    $enlace = lroute('properties.show', ['slug' => $property->slug], $property->translated()?->locale);
@endphp

{{-- data-compare-card marca desde donde despega la miniatura que vuela hasta
     la barra del comparador (resources/js/compare.js). --}}
<article data-reveal data-compare-card
         {{ $attributes->merge(['class' => 'group overflow-hidden rounded-xl border border-surface-variant
                bg-surface-container-lowest ambient-shadow hover-lift']) }}>

    <a href="{{ $enlace }}" class="block">
        <div class="relative h-64 overflow-hidden bg-surface-container">
            @if ($imagen)
                {{--
                    La tarjeta usa la MINIATURA, no la foto completa.

                    Se medía en el navegador: la tarjeta muestra la imagen a
                    284 px y estaba descargando la de 1024 —3,6 veces más de
                    lo que se ve—, con archivos de hasta 163 KB. Doce tarjetas
                    sumaban 1 MB de imágenes para pintar una rejilla.

                    La miniatura ya existía y solo la usaba la galería del
                    detalle. Es el mismo recorte 600×400 que necesita la
                    tarjeta.
                --}}
                <img src="{{ $imagen->thumbnailUrl() }}"
                     alt="{{ $imagen->altText() }}"
                     width="600" height="400"
                     @if ($eager) fetchpriority="high" @else loading="lazy" @endif
                     decoding="async"
                     class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
            @else
                <div class="flex size-full items-center justify-center">
                    <span class="material-symbols-outlined text-[48px] text-outline-variant">
                        {{ $property->type?->icon ?: 'home' }}
                    </span>
                </div>
            @endif

            @php
                $corners = [];
                $statusPosition = $property->status === \App\Enums\PropertyStatus::Available
                    ? \App\Support\PriceBadge::available()['position'] : 'top-left';
                $corners[$statusPosition][] = 'status';
                if ($property->is_investment) {
                    $corners[\App\Support\PriceBadge::investment()['position']][] = 'investment';
                }
                $corners[\App\Support\PriceBadge::current()['position']][] = 'price';
            @endphp
            @foreach (['top', 'bottom'] as $edge)
                <div class="pointer-events-none absolute inset-x-sm flex flex-wrap gap-xs {{ $edge === 'top' ? 'top-sm items-start' : 'bottom-sm items-end' }}">
                    @foreach (['left', 'right'] as $side)
                        @php $corner = $edge.'-'.$side; @endphp
                        @isset($corners[$corner])
                            <div data-corner="{{ $corner }}" class="flex flex-col gap-xs"
                                 style="max-width:100%;align-items:{{ $side === 'left' ? 'flex-start' : 'flex-end;margin-left:auto' }}">
                                @foreach ($corners[$corner] as $item)
                                    @if ($item === 'status')
                                        <x-status-chip :status="$property->status" class="shrink-0" />
                                    @elseif ($item === 'investment')
                                        <x-investment-badge />
                                    @else
                                        <x-price-badge>{{ $property->formattedPrice() }}</x-price-badge>
                                    @endif
                                @endforeach
                            </div>
                        @endisset
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="p-sm">
            <h3 class="mb-xs truncate text-title-lg text-on-surface">
                {{ $property->title }}
            </h3>

            <p class="mb-sm flex items-center gap-xs text-body-md text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
                {{ $property->locationLabel() ?: $property->type?->name }}
            </p>

            {{--
                Meta-grid: SOLO las cifras que existen.

                Antes se pintaban siempre las tres con un guion cuando faltaba
                el dato, y eso daba dos resultados malos a la vez: un solar
                anunciando «— Habs — Baños», que no tiene sentido ni aunque el
                dato estuviera, y una rejilla de tarjetas llena de guiones que
                hace parecer el catálogo a medio cargar.

                Se muestra lo que se sabe. Si no se sabe nada, la fila
                desaparece y la tarjeta se cierra limpia después de la
                ubicación.
            --}}
            @php
                $specs = collect([
                    $property->bedrooms ? [
                        'bed',
                        __('property.specs.bedrooms'),
                        $property->bedrooms.' '.__('property.specs_short.bedrooms'),
                    ] : null,
                    $property->bathrooms ? [
                        'bathtub',
                        __('property.specs.bathrooms'),
                        rtrim(rtrim(number_format($property->bathrooms, 1), '0'), '.')
                            .' '.__('property.specs_short.bathrooms'),
                    ] : null,
                    $property->parking_spaces ? [
                        'directions_car',
                        __('property.specs.parking'),
                        $property->parking_spaces.' '.__($property->parking_spaces == 1
                            ? 'property.specs_short.parking_one'
                            : 'property.specs_short.parking_many'),
                    ] : null,
                    // En un terreno o un solar la cifra que importa es la
                    // superficie del terreno, no la construida.
                    // La superficie usa el MISMO separador de miles que el
                    // precio de la propia tarjeta y que el comparador: la coma.
                    // Con el punto salia «1.408 m²» junto a «US$ 180,000», dos
                    // convenios distintos en la misma ficha, y en ingles esa
                    // cifra se lee como uno coma cuatro.
                    ($area = $property->construction_area ?: $property->land_area) ? [
                        'square_foot',
                        __('property.specs.area'),
                        number_format($area, 0, '.', ',').' m²',
                    ] : null,
                ])->filter()->take(4)->values();
            @endphp

            @if ($specs->isNotEmpty())
                <dl @class([
                    'grid gap-xs border-t border-surface-variant pt-sm',
                    'grid-cols-1' => $specs->count() === 1,
                    'grid-cols-2' => $specs->count() === 2,
                    'grid-cols-3' => $specs->count() === 3,
                    'grid-cols-2 sm:grid-cols-4' => $specs->count() === 4,
                ])>
                    @foreach ($specs as $spec)
                        <div @class([
                            'flex min-w-0 flex-col items-center',
                            'border-l border-surface-variant' => $specs->count() >= 3 && $loop->index > 0,
                        ])>
                            <span class="material-symbols-outlined mb-1 inline-flex size-5 shrink-0 items-center
                                         justify-center text-[20px] leading-none text-outline">{{ $spec[0] }}</span>
                            <dt class="sr-only">{{ $spec[1] }}</dt>
                            {{--
                                Sin whitespace-nowrap. La columna mide lo mismo
                                para las cuatro cifras, asi que una etiqueta
                                larga no podia encogerse y se derramaba sobre la
                                de al lado: en ingles se leia «1.5 Baths1
                                Parking space». Ahora, si algun idioma vuelve a
                                pasarse de ancho, parte la linea en lugar de
                                invadir la columna vecina.
                            --}}
                            <dd class="text-center text-label-md text-on-surface">{{ $spec[2] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

        </div>
    </a>

    {{-- El botón de comparar va FUERA del enlace: un formulario dentro de un
         <a> es HTML inválido y el navegador lo desanida de forma impredecible. --}}
    @if ($compare)
        <div class="border-t border-surface-variant px-sm py-xs">
            <x-compare-toggle :property="$property" />
        </div>
    @endif
</article>
@endif
