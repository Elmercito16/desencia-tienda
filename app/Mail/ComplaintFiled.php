<?php

namespace App\Mail;

use App\Models\Complaint;
use App\Services\Negocio;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Copia de la hoja de reclamación que se envía al consumidor (y al negocio) apenas se registra */
class ComplaintFiled extends Mailable
{
    public function __construct(public Complaint $complaint) {}

    public function envelope(): Envelope
    {
        $c = $this->complaint;

        return new Envelope(
            subject: (Complaint::TYPES[$c->type] ?? 'Reclamo')." N.º {$c->number} · Libro de Reclamaciones",
            replyTo: array_filter([Negocio::datos()['correo']]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.complaint', with: [
            'c' => $this->complaint->toPublicArray(),
            'negocio' => Negocio::publicos(),
            'url' => route('complaints.show', $this->complaint->token),
        ]);
    }
}
