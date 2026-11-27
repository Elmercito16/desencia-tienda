<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Reseña de un cliente: foto, nombre, comentario y valoración de 1 a 5 (con frascos o decants en vez de estrellas) */
class Testimonial extends Model
{
    public const ICONS = [
        'perfume' => 'Frascos de perfume',
        'decant' => 'Decants',
    ];

    protected $fillable = [
        'name', 'city', 'photo', 'comment', 'purchase', 'rating', 'rating_icon', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'rating' => 'integer', 'sort_order' => 'integer'];

    protected static function booted(): void
    {
        // No dejar fotos sueltas: al cambiarla o borrar la reseña se elimina el archivo anterior
        static::updated(function (Testimonial $t) {
            $old = $t->getOriginal('photo');
            if ($t->wasChanged('photo') && $old) {
                Storage::disk(Product::imageDisk())->delete($old);
            }
        });
        static::deleted(function (Testimonial $t) {
            if ($t->photo) {
                Storage::disk(Product::imageDisk())->delete($t->photo);
            }
        });
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Storage::disk(Product::imageDisk())->url($this->photo) : null;
    }

    /** Lo que recibe la sección de reseñas de resources/js/Pages/Home.jsx */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'city' => $this->city,
            'photo' => $this->photoUrl(),
            'comment' => $this->comment,
            'purchase' => $this->purchase,
            'rating' => max(1, min(5, $this->rating)),
            'rating_icon' => $this->rating_icon === 'decant' ? 'decant' : 'perfume',
        ];
    }
}
