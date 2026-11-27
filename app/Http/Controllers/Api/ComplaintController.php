<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\ComplaintFiled;
use App\Models\Complaint;
use App\Services\Negocio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Registra una hoja del Libro de Reclamaciones enviada desde /libro-de-reclamaciones */
class ComplaintController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'name' => ['required', 'string', 'max:120'],
            'document_type' => ['required', Rule::in(array_keys(Complaint::DOCUMENT_TYPES))],
            'document_number' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{6,20}$/'],
            'address' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\s]{6,15}$/'],
            'email' => ['required', 'email', 'max:160'],
            'is_minor' => ['boolean'],
            'guardian_name' => ['nullable', 'required_if:is_minor,true', 'string', 'max:120'],
            'item_type' => ['required', Rule::in(array_keys(Complaint::ITEM_TYPES))],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'order_code' => ['nullable', 'string', 'max:20'],
            'item_description' => ['required', 'string', 'max:500'],
            'detail' => ['required', 'string', 'min:10', 'max:3000'],
            'request' => ['required', 'string', 'min:5', 'max:2000'],
            'response_channel' => ['required', Rule::in(array_keys(Complaint::CHANNELS))],
        ], [
            'document_number.regex' => 'Ingresa un número de documento válido.',
            'phone.regex' => 'Ingresa un teléfono válido.',
            'guardian_name.required_if' => 'Si eres menor de edad, indica el nombre de tu padre, madre o apoderado.',
            'detail.min' => 'Cuéntanos con un poco más de detalle qué pasó.',
        ]);

        $complaint = Complaint::register([
            ...$data,
            'is_minor' => (bool) ($data['is_minor'] ?? false),
            'guardian_name' => ($data['is_minor'] ?? false) ? $data['guardian_name'] : null,
            'order_code' => isset($data['order_code']) ? strtoupper(trim($data['order_code'])) : null,
            'ip' => $request->ip(),
        ]);

        // Copia de la hoja al correo del consumidor (y al del negocio). Si el correo falla, el reclamo igual queda registrado.
        try {
            $mail = Mail::to($complaint->email);
            if ($business = Negocio::datos()['correo']) {
                $mail->bcc($business);
            }
            $mail->send(new ComplaintFiled($complaint));
            if (! in_array(config('mail.default'), ['log', 'array'], true)) {
                $complaint->update(['copy_sent_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar la copia del reclamo '.$complaint->number.': '.$e->getMessage());
        }

        return response()->json(['number' => $complaint->number, 'token' => $complaint->token], 201);
    }
}
