<p class="mb-md text-body-md text-on-surface-variant">
    Búsqueda web · {{ config('services.search_console.site') }} · Fechas del Pacífico.
    Los datos recientes pueden cambiar. Actualización cada 15 minutos al consultar.
</p>
@if (session('gsc_message'))
    <p role="status" class="mb-sm">{{ session('gsc_message') }}</p>
@endif
@if ($configured && auth()->user()->hasRole('super_admin'))
    <div class="mb-md flex flex-wrap items-center gap-sm">
        <form method="POST" action="{{ route('admin.gsc.connect') }}">
            @csrf
            <button class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">
                {{ $connected ? 'Volver a conectar' : 'Conectar con Google' }}
            </button>
        </form>
        @if ($connected)
            <form method="POST" action="{{ route('admin.gsc.disconnect') }}">
                @csrf
                <button class="h-11 rounded-lg border border-outline-variant px-sm text-label-md">Desconectar de ERA Realty</button>
            </form>
        @endif
    </div>
@endif
@if ($error)
    <p role="alert">{{ $error }}</p>
@elseif (! $data['total'])
    <p>Google aún no devuelve datos para estas fechas.</p>
@else
    @php
        $metrics = ['clicks' => 'Clics', 'impressions' => 'Impresiones', 'ctr' => 'CTR', 'position' => 'Posición media'];
        $format = static fn ($key, $value) => match ($key) {
            'ctr' => number_format($value * 100, 2, ',', '.').' %',
            'position' => number_format($value, 1, ',', '.'),
            default => number_format($value, 0, ',', '.'),
        };
    @endphp
    <dl class="grid grid-cols-1 gap-sm sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($metrics as $key => $label)
            <div class="rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-sm ambient-shadow">
                <dt class="text-caption uppercase tracking-wider text-on-surface-variant">{{ $label }}</dt>
                <dd class="mt-xs font-heading text-headline-md-mobile">{{ $format($key, $data['total'][$key]) }}</dd>
            </div>
        @endforeach
    </dl>
    @foreach (['query' => 'Consultas', 'page' => 'Páginas', 'country' => 'Países', 'device' => 'Dispositivos'] as $dimension => $title)
        <h2 id="gsc-{{ $dimension }}" class="mt-md mb-xs font-heading">{{ $title }} · principales por clics</h2>
        <div tabindex="0" role="region" aria-labelledby="gsc-{{ $dimension }}"
             class="overflow-auto rounded-xl border border-outline-variant/40 bg-surface-container-lowest">
            <table class="w-full text-right text-body-md">
                <thead>
                    <tr>
                        <th scope="col" class="p-sm text-left">{{ $title }}</th>
                        @foreach ($metrics as $label)
                            <th scope="col" class="whitespace-nowrap p-sm">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data[$dimension] as $row)
                        <tr class="border-t border-outline-variant/40">
                            <th scope="row" class="sticky left-0 bg-surface-container-lowest p-sm text-left font-normal"
                                style="max-width: min(40vw, 32rem); overflow-wrap: anywhere">{{ $row['keys'][0] }}</th>
                            @foreach ($metrics as $key => $label)
                                <td class="whitespace-nowrap p-sm">{{ $format($key, $row[$key]) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-sm text-left">Sin desglose disponible.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endforeach
@endif
