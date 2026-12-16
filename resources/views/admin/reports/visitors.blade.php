@extends('admin.layouts.app')
@section('title', 'Actividad de visitantes')
@section('content')
@php
    $number = static fn ($value) => number_format($value, 0, ',', '.');
    $card = 'rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow';
    $date = static fn ($value) => implode('/', array_reverse(explode('-', $value)));
@endphp
<a class="mb-md inline-flex text-label-md text-secondary hover:underline" href="{{ route('admin.reports.index') }}">← Volver a reportes</a>
@include('admin.reports.marketing-realtime')
<section class="{{ $card }} mb-md">
    <h2 class="mb-sm font-heading text-title-lg">En la web ahora · Contador de ERA Realty</h2>
    <div class="flex flex-wrap items-center gap-md">
        @include('admin.reports.live', ['online' => $stats['online']])
        <p><strong>{{ $number($stats['today']) }}</strong> visitantes hoy</p>
        <p><strong>{{ $number($stats['month']) }}</strong> visitantes este mes</p>
    </div>
    <p class="mt-sm text-body-md text-on-surface-variant">El contador en línea se actualiza cada 30 segundos. Cuenta navegadores que tuvieron la web visible. Estas tres cifras no dependen del filtro de fechas.</p>
</section>
<form method="GET" class="{{ $card }} mb-md">
    @if ($errors->any())
        <p role="alert">{{ $errors->first() }}</p>
    @endif
    <div class="flex flex-wrap items-end gap-sm">
        @foreach (['desde' => ['Desde', $desde], 'hasta' => ['Hasta', $hasta]] as $key => [$label, $day])
            <label>{{ $label }}
                <input class="block h-11 rounded-lg border border-outline-variant bg-surface-container-lowest px-sm" type="date"
                       name="{{ $key }}" required value="{{ $day->toDateString() }}" max="{{ $today->toDateString() }}">
            </label>
        @endforeach
        <button class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">Aplicar</button>
        @foreach ([7, 30, 90] as $days)
            <a class="inline-flex h-11 items-center text-label-md text-secondary hover:underline"
               href="{{ route('admin.reports.visitors', ['desde' => $today->copy()->subDays($days - 1)->toDateString(), 'hasta' => $today->toDateString()]) }}">Últimos {{ $days }} días</a>
        @endforeach
    </div>
</form>
<h2 class="font-heading text-title-lg">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</h2>
<p class="mb-sm text-body-md text-on-surface-variant">
    Hora de República Dominicana.
    @if ($stats['first'])
        Datos disponibles desde el {{ $date($stats['first']) }}.
    @else
        Aún no se han registrado visitas. Los datos aparecerán cuando alguien abra la web pública.
    @endif
</p>
<dl class="grid grid-cols-1 gap-sm lg:grid-cols-3">
    @foreach ([
        'visitors' => ['Visitantes', 'Navegadores diferentes, aunque vuelvan varias veces'],
        'visits' => ['Visitas', 'Se cuenta una nueva entrada tras 30 minutos sin actividad'],
        'views' => ['Páginas vistas', 'Cada página abierta, incluidas las recargas'],
    ] as $key => [$label, $help])
        <div class="{{ $card }}">
            <dt class="font-semibold">{{ $label }}</dt>
            <dd class="mt-xs font-heading text-headline-md-mobile">{{ !$stats['first'] || $hasta->toDateString() < $stats['first'] ? '—' : $number($stats[$key]) }}</dd>
            <dd class="mt-xs text-body-md text-on-surface-variant">({{ $help }})</dd>
        </div>
    @endforeach
</dl>
<p class="mt-sm text-body-md">Los visitantes son una estimación: una persona que usa su celular y su computadora puede contar dos veces. No contamos al equipo con sesión iniciada ni a los robots que identificamos.</p>
@if ($stats['previous'] !== null)
    <p class="mt-xs text-body-md">En el período anterior de igual duración hubo {{ $number($stats['previous']) }} visitantes.
        @php $delta = $stats['visitors'] - $stats['previous']; @endphp
        <strong>{{ $delta === 0 ? 'La cifra se mantuvo.' : $number(abs($delta)).' '.($delta > 0 ? 'más' : 'menos').' en el período seleccionado.' }}</strong>
    </p>
@else
    <p class="mt-xs text-body-md text-on-surface-variant">La comparación aparecerá cuando haya datos de un período anterior completo.</p>
@endif
<section class="{{ $card }} mt-md">
    <h2 class="font-heading text-title-lg">Visitantes por día</h2>
    <p class="mb-sm text-body-md text-on-surface-variant">Quien vuelve otro día aparece en ambas fechas, pero solo una vez en el total del período.</p>
    <div tabindex="0" role="region" aria-label="Gráfica diaria de visitantes" class="overflow-auto">
        <div class="flex items-end gap-xs">
            @php $peak = max(1, max($stats['daily'])); @endphp
            @foreach ($stats['daily'] as $day => $value)
                <div class="text-center text-caption" style="min-width: 3rem; flex: 1">
                    <span>{{ $value === null ? '—' : $number($value) }}</span>
                    <div class="rounded-lg bg-secondary" style="height: {{ round(120 * $value / $peak) }}px"></div>
                    <time datetime="{{ $day }}">{{ substr($date($day), 0, 5) }}</time>
                </div>
            @endforeach
        </div>
    </div>
</section>
<div class="mt-md grid grid-cols-1 gap-md lg:grid-cols-2">
    @foreach ([
        'sources' => ['Procedencia', 'Desde dónde llegaron, cuando el enlace lo indica'],
        'devices' => ['Dispositivos', 'Con qué equipo entraron'],
        'countries' => ['Países', 'Desde dónde se conectaron, según la ubicación aproximada'],
        'hours' => ['Horas de mayor actividad', 'A qué hora comenzaron las visitas'],
        'pages' => ['Páginas más vistas', 'Qué partes de la web abrieron más veces'],
    ] as $group => [$title, $help])
        <section class="{{ $card }}">
            <h2 class="font-heading text-title-lg">{{ $title }}</h2>
            <p class="mb-sm text-body-md text-on-surface-variant">({{ $help }})</p>
            @forelse (array_slice($stats['groups'][$group], 0, 10, true) as $label => $count)
                <div class="flex items-center justify-between gap-sm border-t border-outline-variant/40 py-sm text-body-md">
                    <span style="overflow-wrap:anywhere" @if ($group === 'countries' && $label !== 'XX') data-country="{{ $label }}" @endif>{{ match ($group) {
                        'countries' => $label === 'XX' ? 'País desconocido' : $label,
                        'hours' => $label.':00',
                        'pages' => in_array($label, ['/', '/en']) ? 'Inicio'.($label === '/en' ? ' (inglés)' : '') : ucfirst(str_replace(['-', '/'], [' ', ' › '], rawurldecode(ltrim($label, '/')))),
                        default => $label,
                    } }}</span>
                    <strong class="whitespace-nowrap">{{ $number($count) }} {{ $group === 'pages' ? 'vista' : 'visita' }}{{ $count === 1 ? '' : 's' }}</strong>
                </div>
            @empty
                <p class="text-body-md">Sin datos para estas fechas.</p>
            @endforelse
        </section>
    @endforeach
</div>
@push('scripts')
<script>
if (Intl.DisplayNames) {
    const names = new Intl.DisplayNames(['es'], {type: 'region'});
    document.querySelectorAll('[data-country]').forEach(el => el.textContent = names.of(el.dataset.country));
}
</script>
@endpush
@endsection
