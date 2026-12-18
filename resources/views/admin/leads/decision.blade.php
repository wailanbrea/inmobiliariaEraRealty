<section class="mb-md space-y-sm">
    <h2 class="text-title-lg">Solicitud de publicación</h2>
    @if(isset($lead->details['decision']))
        <p>{{ $lead->details['decision'] === 'approved' ? 'Aprobada' : 'Rechazada' }} · {{ $lead->details['decided_at'] }}</p>
        @if(!empty($lead->details['reason']))<p>{{ $lead->details['reason'] }}</p>@endif
        @if(isset($lead->details['cleanup']))<p role="alert">Eliminación de fotos pendiente.</p>@endif
        @if(!$lead->email)
            <p>Sin correo. Contacta por teléfono.</p>
        @elseif(isset($lead->details['notified_at']))
            <p>Correo enviado: {{ $lead->details['notified_at'] }}</p>
        @else
            <p>Correo pendiente.</p>
        @endif
        @if(isset($lead->details['cleanup']) || ($lead->email && empty($lead->details['notified_at'])))
            <form method="POST" action="{{ route('admin.submissions.finish', $lead) }}">
                @csrf
                <button class="rounded-lg bg-primary-container p-sm text-on-primary">Reintentar finalización</button>
            </form>
        @endif
    @elseif(!$lead->property_id)
        <p>{{ $lead->email ? 'Se notificará la decisión por correo.' : 'Sin correo. Contacta por teléfono.' }}</p>
        <a class="block rounded-lg bg-primary-container p-sm text-center text-on-primary" href="{{ route('admin.submissions.review', $lead) }}">Revisar y editar antes de publicar</a>
        <button type="button" class="rounded-lg border border-outline-variant p-sm" onclick="document.getElementById('reject-request').showModal()">Rechazar solicitud</button>
        <style>
            #reject-request:modal { margin:auto; width:min(92vw,30rem); overscroll-behavior:contain }
            #reject-request::backdrop { background:#111a3199; overflow:hidden; overscroll-behavior:contain }
        </style>
        <dialog id="reject-request" aria-labelledby="reject-title" class="rounded-xl p-md">
            <h1 id="reject-title" class="text-title-lg">¿Rechazar la solicitud #{{ $lead->id }}?</h1>
            <p>Se eliminarán definitivamente las {{ count($lead->details['photos'] ?? []) }} fotos de esta solicitud. Se conservará el registro de contacto.</p>
            <form method="dialog"><button autofocus class="mt-sm mb-sm rounded-lg border border-outline-variant p-sm">Cancelar</button></form>
            <form method="POST" action="{{ route('admin.submissions.reject', $lead) }}" class="space-y-sm">
                @csrf
                <label class="grid gap-xs">Motivo para el propietario (opcional)
                    <textarea name="reason" maxlength="500" class="rounded-lg border border-outline-variant p-sm">{{ old('reason') }}</textarea>
                </label>
                <button name="confirm_rejection" value="1" class="rounded-lg p-sm" style="background:#a51b22;color:white">Rechazar y eliminar fotos</button>
            </form>
        </dialog>
    @endif
    <p class="text-caption">El estado de seguimiento del contacto se gestiona por separado.</p>
</section>
