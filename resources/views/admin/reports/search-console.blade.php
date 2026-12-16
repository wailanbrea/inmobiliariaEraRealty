@if ($error)
    <p role="alert">{{ $error }}</p>
@elseif (! $data['total'])
    <p>La conexión funciona, pero Google aún no muestra resultados para estas fechas. Prueba con los últimos 30 o 90 días.</p>
@else
    @php
        $total = $data['total'];
        $metrics = [
            'impressions' => ['Impresiones', 'Veces que Google mostró tu sitio en los resultados', 'visibility'],
            'clicks' => ['Clics', 'Veces que alguien hizo clic en un enlace a tu sitio desde Google', 'ads_click'],
            'ctr' => ['CTR', 'Porcentaje de apariciones que terminaron en un clic', 'percent'],
            'position' => ['Posición media', 'Lugar promedio de tu primer resultado en Google. El 1 es el mejor', 'leaderboard'],
        ];
        $sections = [
            'query' => ['Consultas', 'Qué escribió la gente en Google', 'Búsqueda'],
            'page' => ['Páginas', 'Qué enlaces de tu sitio aparecieron en Google', 'Página'],
            'country' => ['Países', 'Desde dónde se hicieron las búsquedas', 'País'],
            'device' => ['Dispositivos', 'Qué equipo usó la gente para buscar', 'Equipo'],
        ];
        $devices = ['MOBILE' => 'Celular', 'DESKTOP' => 'Computadora', 'TABLET' => 'Tableta'];
        $countries = __('admin/countries');
        $format = static fn ($key, $value) => match ($key) {
            'ctr' => number_format($value * 100, 2, ',', '.').' %',
            'position' => number_format($value, 1, ',', '.'),
            default => number_format($value, 0, ',', '.'),
        };
    @endphp
    <section class="mb-md rounded-xl bg-surface-container p-md">
        <h2 class="font-heading text-title-lg text-on-surface">Cómo te encontraron en Google</h2>
        <p class="mt-xs text-body-md text-on-surface">
            Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }},
            Google mostró tu sitio <strong>{{ $format('impressions', $total['impressions']) }} {{ $total['impressions'] == 1 ? 'vez' : 'veces' }}</strong>
            @if ($total['clicks'] == 0)
                y todavía no registró clics en esos resultados.
            @else
                y registró <strong>{{ $format('clicks', $total['clicks']) }} {{ $total['clicks'] == 1 ? 'clic' : 'clics' }}</strong> hacia tu sitio.
            @endif
        </p>
        <p class="mt-xs text-body-md text-on-surface-variant">
            Una misma persona puede ver tu sitio varias veces. Este informe solo cuenta la búsqueda web de Google, sin anuncios ni visitas desde redes sociales o enlaces directos.
        </p>
    </section>
    <dl class="grid grid-cols-1 gap-sm sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($metrics as $key => [$label, $help, $icon])
            <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-sm ambient-shadow">
                <dt class="flex items-center justify-between gap-xs text-body-md font-semibold">
                    {{ $label }}
                    <span aria-hidden="true" class="material-symbols-outlined text-secondary">{{ $icon }}</span>
                </dt>
                <dd>
                    <span class="mt-xs block font-heading text-headline-md-mobile">{{ $format($key, $total[$key]) }}</span>
                    <span class="mt-xs block text-body-md text-on-surface-variant">({{ $help }})</span>
                </dd>
            </div>
        @endforeach
    </dl>
    <p class="mt-sm text-body-md text-on-surface-variant">
        <strong>Cómo leer el CTR:</strong> si Google muestra tu sitio 100 veces y recibe 5 clics, el CTR es del 5 %.
    </p>
    <p class="mt-xs text-body-md text-on-surface-variant">
        Las tablas muestran hasta 10 resultados por categoría. Google omite algunas búsquedas por privacidad, así que las cifras pueden sumar menos que el total.
    </p>
    @foreach ($sections as $dimension => [$title, $help, $column])
        <h2 id="gsc-{{ $dimension }}" class="mt-md mb-xs font-heading text-title-lg">
            {{ $title }} <span class="font-body text-body-md font-normal text-on-surface-variant">({{ $help }})</span>
        </h2>
        @if (empty($data[$dimension]))
            <p class="rounded-xl bg-surface-container-lowest p-sm text-body-md">
                {{ $dimension === 'query' ? 'Google registró apariciones, pero no muestra las palabras que se buscaron en estas fechas.' : 'Google no ofrece este detalle para las fechas elegidas.' }}
            </p>
            @continue
        @endif
        <div tabindex="0" role="region" aria-labelledby="gsc-{{ $dimension }}"
             class="overflow-auto rounded-xl border border-outline-variant/40 bg-surface-container-lowest">
            <table class="w-full text-right text-body-md">
                <thead class="bg-surface-container">
                    <tr>
                        <th scope="col" class="sticky left-0 bg-surface-container p-sm text-left">{{ $column }}</th>
                        @foreach ($metrics as [$label])
                            <th scope="col" class="whitespace-nowrap p-sm">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (collect($data[$dimension])->sortByDesc(fn ($row) => [$row['clicks'], $row['impressions']]) as $row)
                        @php
                            $value = $row['keys'][0];
                            $name = match ($dimension) {
                                'country' => $countries[strtolower($value)] ?? strtoupper($value),
                                'device' => $devices[strtoupper($value)] ?? $value,
                                'page' => rtrim($value, '/') === rtrim(config('services.search_console.site'), '/')
                                    ? 'Página de inicio' : ucfirst(str_replace('-', ' ', rawurldecode(basename(parse_url($value, PHP_URL_PATH) ?: '/')))),
                                default => $value,
                            };
                        @endphp
                        <tr class="border-t border-outline-variant/40">
                            <th scope="row" class="sticky left-0 bg-surface-container-lowest p-sm text-left font-normal"
                                style="max-width: min(40vw, 32rem); overflow-wrap: anywhere">
                                {{ $name }}
                                @if ($dimension === 'page')
                                    <span class="block text-caption text-on-surface-variant">{{ $value }}</span>
                                @endif
                            </th>
                            @foreach ($metrics as $key => $metric)
                                <td class="whitespace-nowrap p-sm">{{ $format($key, $row[$key]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    <p class="mt-md text-caption text-on-surface-variant">
        Google agrupa los datos según la hora del Pacífico de Estados Unidos. Los días recientes pueden cambiar. Al consultar, el panel reutiliza los datos hasta 15 minutos.
    </p>
@endif
