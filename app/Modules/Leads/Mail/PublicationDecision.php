<?php

namespace App\Modules\Leads\Mail;

use App\Modules\Leads\Models\Lead;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PublicationDecision extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->lead->details['locale'] ?? 'es') === 'en'
            ? 'Your listing request · ERA Realty RD' : 'Tu solicitud de publicación · ERA Realty RD');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.leads.decision');
    }
}
