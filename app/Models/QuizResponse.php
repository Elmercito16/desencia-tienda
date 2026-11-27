<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Un test "Encuentra tu perfume ideal" completado (sin datos personales) */
class QuizResponse extends Model
{
    protected $fillable = [
        'token', 'para', 'momento', 'aromas', 'intensidad', 'formato', 'recommended',
        'clicked_add', 'clicked_combo', 'clicked_whatsapp',
    ];

    protected $casts = [
        'aromas' => 'array',
        'recommended' => 'array',
        'clicked_add' => 'boolean',
        'clicked_combo' => 'boolean',
        'clicked_whatsapp' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (QuizResponse $r) {
            $r->token ??= Str::random(32);
        });
    }
}
