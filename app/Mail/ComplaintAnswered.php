<?php

namespace App\Mail;

use App\Models\Complaint;
use App\Services\Negocio;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Respuesta del negocio a un reclamo o queja */
class ComplaintAnswered extends Mailable
{
    public function __construct(public Complaint $complaint) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Respuesta a tu ".mb_strtolower(Complaint::TYPES[$this->complaint->type] ?? 'reclamo')." N.º {$this->complaint->number}",
            replyTo: array_filter([Negocio::datos()['correo']]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.complaint-answer', with: [
            'c' => $this->complaint->toPublicArray(),
            'negocio' => Negocio::publicos(),
            'url' => route('complaints.show', $this->complaint->token),
        ]);
    }
}
