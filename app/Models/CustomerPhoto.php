<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Foto de un cliente para la galería "Nuestros clientes" del inicio */
class CustomerPhoto extends Model
{
    protected $fillable = ['image', 'caption', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    protected static function booted(): void
    {
        // No dejar fotos sueltas: al cambiarla o borrarla se elimina el archivo anterior
        static::updated(function (CustomerPhoto $p) {
            $old = $p->getOriginal('image');
            if ($p->wasChanged('image') && $old) {
                Storage::disk(Product::imageDisk())->delete($old);
            }
        });
        static::deleted(function (CustomerPhoto $p) {
            if ($p->image) {
                Storage::disk(Product::imageDisk())->delete($p->image);
            }
        });
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderByDesc('id');
    }

    public function imageUrl(): string
    {
        return Storage::disk(Product::imageDisk())->url($this->image);
    }

    /** Título y texto de la sección (se editan en el panel con "Texto de la sección") */
    public static function section(): array
    {
        return array_replace(config('tienda.clientes'), array_filter(
            (array) Setting::get('clientes', []),
            fn ($v) => $v !== null
        ));
    }

    /** Lo que recibe resources/js/components/CustomerPhotos.jsx (null si la sección no se muestra) */
    public static function forHome(): ?array
    {
        $section = static::section();
        if (! $section['activo']) {
            return null;
        }
        $photos = static::visible()->limit(60)->get();
        if ($photos->isEmpty()) {
            return null;
        }

        return [
            'kicker' => $section['etiqueta'],
            'title' => $section['titulo'],
            'text' => $section['texto'],
            'photos' => $photos->map(fn (CustomerPhoto $p) => [
                'id' => $p->id,
                'url' => $p->imageUrl(),
                'caption' => $p->caption,
            ])->values()->all(),
        ];
    }
}
