@extends('admin.layouts.app')
@section('title', 'Solicitudes de publicación')
@section('content')
<nav class="mb-md flex flex-wrap gap-sm" aria-label="Estado de publicación">
    @foreach(['pending' => 'Pendientes', 'approved' => 'Aprobadas', 'rejected' => 'Rechazadas', 'all' => 'Todas'] as $key => $label)
        <a href="{{ route('admin.submissions.index', ['state' => $key]) }}"
           @class(['rounded-lg px-sm py-xs', 'bg-primary-container text-on-primary' => $filter === $key, 'border border-outline-variant' => $filter !== $key])>{{ $label }}</a>
    @endforeach
</nav>
<div class="space-y-sm">
    @forelse($submissions as $item)
        <a href="{{ route('admin.leads.show', $item) }}" class="flex flex-wrap items-center justify-between gap-sm rounded-xl bg-surface-container-lowest p-md ambient-shadow">
            <div>
                <strong>#{{ $item->id }} · {{ $item->name }}</strong>
                <p>{{ $item->details['location'] ?? '' }} · {{ $item->created_at->format('d/m/Y H:i') }}</p>
                @if($item->status === \App\Enums\LeadStatus::Spam)<p>Posible spam</p>@endif
            </div>
            <span>{{ ['approved' => 'Aprobada', 'rejected' => 'Rechazada'][$item->details['decision'] ?? ''] ?? 'Pendiente' }}</span>
            @if(isset($item->details['cleanup']) || (isset($item->details['decision']) && $item->email && empty($item->details['notified_at'])))
                <span>Finalización pendiente</span>
            @endif
            <span class="text-secondary">Ver solicitud →</span>
        </a>
    @empty
        <p>No hay solicitudes en esta sección.</p>
    @endforelse
</div>
{{ $submissions->links() }}
@endsection
