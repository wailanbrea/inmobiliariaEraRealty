<?php

namespace App\Modules\Leads\Controllers\Admin;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Modules\Leads\Mail\PublicationDecision;
use App\Modules\Leads\Models\Lead;
use App\Modules\Properties\Requests\PropertyRequest;
use App\Modules\Properties\Services\PropertyService;
use App\Modules\PropertyImages\Services\PropertyImageService;
use App\Modules\Settings\Services\MailConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('state', 'pending');
        $query = Lead::where('source', LeadSource::PublishProperty);
        if ($filter === 'pending') {
            $query->whereNull('details->decision')->whereNull('property_id');
        } elseif (in_array($filter, ['approved', 'rejected'], true)) {
            $query->where('details->decision', $filter);
        }

        return view('admin.leads.submissions', [
            'submissions' => $query->latest()->paginate(25)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    private function locked(Lead $lead): Lead
    {
        return Lead::where('source', LeadSource::PublishProperty)->lockForUpdate()->findOrFail($lead->id);
    }

    private function pending(Lead $lead): Lead
    {
        $lead = $this->locked($lead);
        abort_if(isset($lead->details['decision']) || $lead->property_id, 409, 'Solicitud ya procesada.');
        foreach ($lead->details['photos'] ?? [] as $path) {
            abort_unless(preg_match('~^lead-photos/[a-zA-Z0-9]{40}\.webp$~D', $path), 422);
        }

        return $lead;
    }

    public function approve(PropertyRequest $request, Lead $lead, PropertyService $properties, PropertyImageService $images): RedirectResponse
    {
        $request->validate([
            'confirm_publication' => 'accepted', 'reviewed_photos' => 'required|in:1',
            'selected' => 'array|max:10', 'selected.*' => 'integer|distinct|between:0,9',
        ], ['confirm_publication.accepted' => 'Confirma que revisaste la ficha y las fotos.']);
        $created = [];
        try {
            DB::transaction(function () use ($request, $lead, $properties, $images, &$created) {
                $record = $this->pending($lead);
                $photos = $record->details['photos'] ?? [];
                $selected = $request->input('selected', []);
                abort_if(array_diff($selected, array_keys($photos)), 422);
                $data = $request->propertyData();
                $data['published_at'] = now();
                $property = $properties->create($data, $request->translationsData(), $request->amenityIds());
                $this->authorize('publish', $property);
                foreach ($selected as $index) {
                    $path = Storage::disk('local')->path($photos[$index]);
                    if (! is_file($path)) {
                        throw ValidationException::withMessages(['photos' => 'Falta una foto seleccionada. Revisa la selección.']);
                    }
                    $file = new UploadedFile($path, 'foto-'.($index + 1).'.webp', 'image/webp', null, true);
                    $image = $images->add($property, $file);
                    foreach ($image->allPaths() as $copy) {
                        $created[] = $copy;
                        if (! Storage::disk('public')->exists($copy) || ! Storage::disk('public')->size($copy)) {
                            throw ValidationException::withMessages(['photos' => 'No se pudo guardar la galería. Vuelve a intentarlo.']);
                        }
                    }
                }
                $record->property_id = $property->id;
                $this->decide($record, 'approved');
            });
        } catch (Throwable $exception) {
            if ($created) {
                Storage::disk('public')->delete($created);
            }
            throw $exception;
        }

        return $this->finish($lead);
    }

    public function reject(Request $request, Lead $lead): RedirectResponse
    {
        $request->validate(['confirm_rejection' => 'accepted', 'reason' => 'nullable|string|max:500']);
        DB::transaction(function () use ($lead, $request) {
            $this->decide($this->pending($lead), 'rejected', $request->input('reason'));
        });

        return $this->finish($lead);
    }

    private function decide(Lead $lead, string $decision, ?string $reason = null): void
    {
        $details = $lead->details ?? [];
        $details['cleanup'] = $details['photos'] ?? [];
        unset($details['photos']);
        $lead->details = array_merge($details, [
            'decision' => $decision, 'reason' => $reason, 'reviewer' => auth()->id(),
            'decided_at' => now()->toDateTimeString(),
        ]);
        $lead->status = $decision === 'approved' ? LeadStatus::Closed : LeadStatus::Lost;
        $lead->save();
    }

    // Solo se eliminan los originales privados después de confirmar la decisión.
    // Si falla el disco o el correo, la acción se puede reintentar sin publicar dos veces.
    public function finish(Lead $lead): RedirectResponse
    {
        $message = DB::transaction(function () use ($lead) {
            $record = $this->locked($lead);
            $details = $record->details;
            abort_unless(isset($details['decision']), 409);
            $disk = Storage::disk('local');
            foreach ($details['cleanup'] ?? [] as $path) {
                abort_unless(preg_match('~^lead-photos/[a-zA-Z0-9]{40}\.webp$~D', $path), 422);
                if ($disk->exists($path) && (! $disk->delete($path) || $disk->exists($path))) {
                    return 'Decisión guardada. Quedan fotos privadas por eliminar. Reintenta la finalización.';
                }
            }
            unset($details['cleanup']);
            $result = $details['decision'] === 'approved' ? 'Propiedad publicada.' : 'Solicitud rechazada. Fotos eliminadas.';
            if ($record->email && empty($details['notified_at'])) {
                try {
                    app(MailConfigService::class)->apply();
                    if (app()->environment('production') && in_array(config('mail.default'), ['log', 'array'], true)) {
                        throw new \RuntimeException('Falta configurar el envío de correo.');
                    }
                    Mail::to($record->email)->send(new PublicationDecision($record));
                    $details['notified_at'] = now()->toDateTimeString();
                    $result .= ' Correo enviado.';
                } catch (Throwable $error) {
                    report($error);
                    $result .= ' No se pudo enviar el correo. Puedes reintentar.';
                }
            }
            $record->update(['details' => $details]);

            return $result.($record->email ? '' : ' Sin correo registrado; contacta por teléfono.');
        });

        return redirect()->route('admin.leads.show', $lead)->with('success', $message);
    }
}
