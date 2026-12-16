<link rel="stylesheet" href="{{ asset('marketing-realtime.css') }}?v={{ filemtime(public_path('marketing-realtime.css')) }}">
<section id="tiempo-real" class="{{ $card }} mb-md" @if ($ga4['property']) data-endpoint="{{ route('admin.reports.visitors.analytics', [], false) }}" @endif>
<div class="rt-head">
    <h2 class="font-heading text-title-lg">Google Analytics · Actividad en tiempo real</h2>
    <span class="inline-flex items-center gap-xs font-semibold">
        @if ($ga4['property'])
            <svg aria-hidden="true" width="12" height="12"><circle cx="6" cy="6" r="6" fill="#16a34a"/></svg>
            {{ $ga4['temporary'] ? 'Conectado en esta sesión' : 'Conectado' }} · {{ $ga4['property'] }}
        @else
            Pendiente de autorización
        @endif
    </span>
</div>
@if (session('ga4_message'))
    <p role="status" class="mb-sm">{{ session('ga4_message') }}</p>
@endif
@if (auth()->user()->hasRole('super_admin') && $ga4['configured'])
    <details class="mb-sm text-body-md" @if (!$ga4['property']) open @endif>
        <summary class="font-semibold">{{ $ga4['property'] ? 'Administrar conexión' : 'Conectar con Google Analytics 4' }}</summary>
        <form class="mt-sm" method="POST" action="{{ route('admin.gsc.analytics.connect') }}">
            @csrf
            <p>Usa la cuenta que administra el flujo web de erarealtyrd.com. Solo pedimos permiso de lectura.</p>
            <label class="mt-sm block">ID numérico de propiedad (opcional, lo buscamos automáticamente)
                <input class="block h-11 rounded-lg border border-outline-variant bg-surface-container-lowest px-sm"
                       inputmode="numeric" name="property" pattern="[1-9][0-9]{0,14}" value="{{ $ga4['property'] }}">
            </label>
            <label class="mt-sm flex items-center gap-xs">
                <input type="checkbox" name="offline" value="1">
                Mantener la conexión para el equipo y activar la medición en la web (permiso cifrado en el servidor).
            </label>
            <p class="mb-sm text-on-surface-variant">Sin marcar, solo verás los datos en esta sesión durante aproximadamente una hora.</p>
            <button class="h-11 rounded-lg bg-primary-container px-md text-label-md font-semibold text-on-primary">Conectar con Google</button>
        </form>
        @if ($ga4['property'])
            <form class="mt-sm" action="{{ route('admin.gsc.analytics.disconnect') }}" method="POST">
                @csrf
                <button class="h-11 rounded-lg border border-outline-variant px-sm text-label-md">Desconectar Google Analytics</button>
            </form>
        @endif
    </details>
@elseif (!$ga4['property'])
    <p>El superadministrador debe conectar la propiedad de Google Analytics de ERA Realty.</p>
@endif
@unless ($ga4['property'])
<details>
<summary class="text-body-md font-semibold">Ver el panel de tiempo real (sin datos hasta conectar)</summary>
@endunless
<span id="rt-time" role="status">{{ $ga4['property'] ? 'Consultando Google…' : 'Conecta Google para ver las cifras.' }}</span>
<div class="m-cards">
@foreach([['five','Usuarios activos','Últimos 5 minutos'],['users','Usuarios activos','Últimos 30 minutos'],['views','Páginas vistas','Últimos 30 minutos'],['keys','Eventos clave','Últimos 30 minutos']] as [$id,$name,$hint])
<div>{{ $name }}<strong id="rt-{{ $id }}">—</strong><small>{{ $hint }}</small></div>
@endforeach
</div>
<h3>Usuarios activos por minuto</h3>
<div id="rt-bars" aria-label="Últimos 30 minutos" tabindex="0"></div>
<div class="rt-head"><small>Hace 29 min</small><small>Minuto actual</small></div>
<div class="rt-grid">
<article class="rt-world">
<div class="rt-head"><h3>Actividad por país</h3><div><button type="button" id="rt-less" aria-label="Alejar mapa">−</button> <button type="button" id="rt-more" aria-label="Acercar mapa">+</button></div></div>
<div id="rt-pan" tabindex="0" aria-label="Mapa desplazable por país"><svg viewBox="0 0 720 340" id="rt-map" role="img" aria-label="Países con usuarios activos"></svg></div>
<div class="rt-head"><span id="rt-place">Selecciona un país con actividad.</span><small>Mapa · Natural Earth</small></div>
<div id="rt-countries"></div>
</article>
<article><h3>Usuarios por dispositivo</h3><div id="rt-devices"></div>
<h3>Usuarios por ciudad</h3><div id="rt-cities"></div></article>
@foreach(['pages'=>'Vistas por página','actions'=>'Consultas y WhatsApp','events'=>'Eventos registrados','audiences'=>'Usuarios por audiencia','keyEvents'=>'Eventos clave por nombre'] as $id=>$title)
<article><h3>{{ $title }}</h3><div id="rt-{{ $id }}"></div></article>
@endforeach
</div>
<p class="text-body-md text-on-surface-variant">GA4 · Se actualiza cada 30 segundos mientras esta pestaña esté visible. Los eventos clave son acciones que marcaste como importantes en Google. La ubicación es aproximada. Un usuario puede aparecer en varios minutos o audiencias. Los clics no confirman ventas.</p>
<p class="mt-xs text-body-md text-on-surface-variant">Google y el contador de ERA pueden mostrar cifras distintas porque miden la actividad de forma diferente. El filtro de fechas solo se aplica al historial de ERA.</p>
@unless ($ga4['property'])
</details>
@endunless
@push('scripts')
    <script defer src="{{ asset('marketing-realtime.js') }}?v={{ filemtime(public_path('marketing-realtime.js')) }}"></script>
@endpush
</section>
