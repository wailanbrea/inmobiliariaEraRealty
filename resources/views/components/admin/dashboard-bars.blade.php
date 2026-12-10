@props(['datos'])

@php
    $filas = collect($datos);
    $maximo = max(1, $filas->max('total') ?? 0);
    $total = $filas->sum('total');
@endphp

@if ($filas->isEmpty())
    <p class="py-md text-center text-body-md text-on-surface-variant">{{ __('admin/reports.empty') }}</p>
@else
    <p class="dashboard-chart-total"><strong>{{ number_format($total, 0, ',', '.') }}</strong> propiedades publicadas</p>
    <dl class="dashboard-bar-list">
        @foreach ($filas as $fila)
            @php
                $ancho = round($fila['total'] / $maximo * 100, 2);
                $porcentaje = $total > 0 ? round($fila['total'] / $total * 100, 1) : 0;
            @endphp
            <div class="dashboard-bar-row">
                <dt>{{ $fila['nombre'] }}</dt>
                <dd class="dashboard-bar-value">
                    <div class="dashboard-bar-track" aria-hidden="true">
                        <span style="width: {{ $ancho }}%; background: {{ $fila['color'] ?? 'var(--color-chart-leads)' }}"></span>
                    </div>
                    <strong>{{ number_format($fila['total'], 0, ',', '.') }}</strong>
                    <span>{{ $porcentaje }} %</span>
                </dd>
            </div>
        @endforeach
    </dl>
    <p class="dashboard-chart-note">Barras comparadas con la categoría de mayor cantidad.</p>
@endif
