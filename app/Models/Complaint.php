<?php

namespace App\Models;

use App\Support\LocalTime;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Hoja del Libro de Reclamaciones virtual */
class Complaint extends Model
{
    /** Plazo de respuesta: 15 días hábiles improrrogables (reclamos y quejas) */
    public const DEADLINE_BUSINESS_DAYS = 15;

    public const TYPES = [
        'reclamo' => 'Reclamo',
        'queja' => 'Queja',
    ];

    public const TYPE_HELP = [
        'reclamo' => 'Disconformidad relacionada a los productos o servicios.',
        'queja' => 'Disconformidad no relacionada a los productos o servicios; o malestar o descontento respecto a la atención al público.',
    ];

    public const STATUSES = [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En proceso',
        'respondido' => 'Respondido',
    ];

    public const DOCUMENT_TYPES = ['DNI' => 'DNI', 'CE' => 'Carné de extranjería', 'PASAPORTE' => 'Pasaporte', 'RUC' => 'RUC'];

    public const ITEM_TYPES = ['producto' => 'Producto', 'servicio' => 'Servicio'];

    public const CHANNELS = ['correo' => 'Correo electrónico', 'domicilio' => 'Carta a mi domicilio'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_minor' => 'boolean',
        'amount' => 'float',
        'due_at' => 'date',
        'responded_at' => 'datetime',
        'copy_sent_at' => 'datetime',
    ];

    /** Registra una hoja nueva con el siguiente número correlativo del año */
    public static function register(array $data): self
    {
        // En hora de Perú: un reclamo hecho a las 9 p. m. del 31/12 es del año que termina, no del siguiente
        $now = LocalTime::now();
        $year = (int) $now->year;

        // Si dos personas reclaman al mismo tiempo, el índice único (año, número) evita duplicados y se reintenta
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $now, $year) {
                    $seq = (int) static::where('year', $year)->max('sequence') + 1;

                    return static::create([
                        ...$data,
                        'year' => $year,
                        'sequence' => $seq,
                        'number' => str_pad((string) $seq, 6, '0', STR_PAD_LEFT).'-'.$year,
                        'token' => Str::random(32),
                        'status' => 'pendiente',
                        'due_at' => static::addBusinessDays($now, self::DEADLINE_BUSINESS_DAYS),
                    ]);
                });
            } catch (QueryException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /** Suma días hábiles (lunes a viernes). Los feriados no se descuentan: el plazo queda del lado seguro. */
    public static function addBusinessDays(CarbonInterface $from, int $days): Carbon
    {
        $date = Carbon::parse($from)->startOfDay();
        while ($days > 0) {
            $date->addDay();
            if (! $date->isWeekend()) {
                $days--;
            }
        }

        return $date;
    }

    /** ¿Ya pasó el día límite? (se compara la fecha de hoy en Perú) */
    public function isOverdue(): bool
    {
        return $this->status !== 'respondido' && $this->due_at->toDateString() < LocalTime::todayDate();
    }

    /** Días hábiles que faltan para el vencimiento (negativo si ya venció), contando desde hoy en Perú */
    public function businessDaysLeft(): int
    {
        $today = Carbon::parse(LocalTime::todayDate());
        $due = Carbon::parse($this->due_at->toDateString());
        if ($due->equalTo($today)) {
            return 0;
        }
        $sign = $due->greaterThan($today) ? 1 : -1;
        [$a, $b] = $sign > 0 ? [$today, $due] : [$due, $today];

        return $sign * (int) $a->diffInWeekdays($b);
    }

    /** Datos para la constancia que ve el consumidor */
    public function toPublicArray(): array
    {
        return [
            'number' => $this->number,
            'created_at' => LocalTime::format($this->created_at),
            'type' => $this->type,
            'type_label' => self::TYPES[$this->type] ?? $this->type,
            'name' => $this->name,
            'document' => (self::DOCUMENT_TYPES[$this->document_type] ?? $this->document_type).' '.$this->document_number,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_minor' => $this->is_minor,
            'guardian_name' => $this->guardian_name,
            'item_type' => self::ITEM_TYPES[$this->item_type] ?? $this->item_type,
            'amount' => $this->amount,
            'order_code' => $this->order_code,
            'item_description' => $this->item_description,
            'detail' => $this->detail,
            'request' => $this->request,
            'response_channel' => self::CHANNELS[$this->response_channel] ?? $this->response_channel,
            'due_at' => $this->due_at->format('d/m/Y'),
            'status' => $this->status,
            'status_label' => self::STATUSES[$this->status] ?? $this->status,
            'response' => $this->response,
            'responded_at' => LocalTime::format($this->responded_at, 'd/m/Y'),
        ];
    }
}
