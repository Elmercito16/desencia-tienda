<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Hora de Perú.
 *
 * La base de datos guarda las fechas en hora internacional (UTC, config/app.php → timezone).
 * Todo lo que se MUESTRA o se cuenta por días (fechas en el panel, plazos de reclamos, reportes)
 * debe pasar por aquí para que salga en hora de Lima (UTC −5).
 */
class LocalTime
{
    public const TZ = 'America/Lima';

    /** Ahora mismo, en hora de Perú */
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ);
    }

    /** Fecha de hoy en Perú ("2026-11-27") */
    public static function todayDate(): string
    {
        return static::now()->toDateString();
    }

    /** Una fecha guardada (en UTC) mostrada en hora de Perú: "27/11/2026 14:42" */
    public static function format(?DateTimeInterface $date, string $format = 'd/m/Y H:i'): ?string
    {
        return $date ? CarbonImmutable::instance($date)->setTimezone(self::TZ)->format($format) : null;
    }
}
