<x-mail::message>
# {{ __('leads.mail.heading') }}

**{{ __('leads.fields.name') }}:** {{ $lead->name }}
**{{ __('leads.fields.phone') }}:** {{ $lead->phone }}
**{{ __('leads.fields.email') }}:** {{ $lead->email ?: '-' }}
**{{ __('leads.fields.source') }}:** {{ $lead->source->value }}

{{ $lead->message }}

@if(!empty($lead->details['photos']))
[Ver solicitud y fotos ({{ count($lead->details['photos']) }})]({{ route('admin.leads.show', $lead) }})
@endif

{{ config('app.name') }}
</x-mail::message>
