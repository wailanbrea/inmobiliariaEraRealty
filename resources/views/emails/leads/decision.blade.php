@php $en = ($lead->details['locale'] ?? 'es') === 'en'; @endphp
<p>{{ $en ? 'Hello' : 'Hola' }}, {{ $lead->name }}:</p>
@if($lead->details['decision'] === 'approved')
    <p>{{ $en ? 'We approved and published your listing.' : 'Aprobamos y publicamos tu propiedad.' }}</p>
    @if($lead->property && ($translation = $lead->property->translated($en ? 'en' : 'es')))
        <p><a href="{{ lroute('properties.show', ['slug' => $translation->slug], $translation->locale) }}">{{ $translation->title }}</a></p>
    @endif
@else
    <p>{{ $en ? 'We could not approve your listing request. We deleted the submitted photos.' : 'No pudimos aprobar tu solicitud de publicación. Eliminamos las fotos enviadas.' }}</p>
    @if(!empty($lead->details['reason']))<p>{{ $lead->details['reason'] }}</p>@endif
@endif
<p>ERA Realty RD</p>
