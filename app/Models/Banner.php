<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    public const LAYOUTS = [
        'producto' => 'Foto a la derecha (ideal: frasco con fondo transparente)',
        'fondo' => 'Foto de fondo a pantalla completa',
    ];

    public const TONES = [
        'oud' => 'Vino (oud)',
        'dark' => 'Café oscuro',
    ];

    /** Movimiento de la foto (las animaciones están en resources/css/app.css → "Hero: movimiento") */
    public const ANIMATIONS = [
        'flotar' => 'Flotar',
        'zoom' => 'Zoom lento',
        'deslizar' => 'Entrar deslizando',
        'brillo' => 'Destello dorado',
        'girar' => 'Giro 3D suave',
        'ninguna' => 'Sin movimiento',
    ];

    public const ANIMATION_HELP = [
        'flotar' => 'La foto sube y baja despacio, como si flotara. Ideal para frascos.',
        'zoom' => 'Acercamiento lento tipo cine. Ideal para fotos de fondo.',
        'deslizar' => 'La foto entra desde un costado cada vez que aparece el banner.',
        'brillo' => 'Un destello de luz dorada recorre la foto de vez en cuando.',
        'girar' => 'El frasco gira un poco de lado a lado, en 3D.',
        'ninguna' => 'La foto se queda quieta.',
    ];

    protected $fillable = [
        'kicker', 'title', 'title_accent', 'text', 'button_label', 'button_link',
        'image', 'video', 'layout', 'tone', 'animation', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    protected static function booted(): void
    {
        // No dejar archivos sueltos: al cambiar la foto o el video (o borrar el banner) se elimina el anterior
        static::updated(function (Banner $b) {
            foreach (['image', 'video'] as $field) {
                $old = $b->getOriginal($field);
                if ($b->wasChanged($field) && $old) {
                    Storage::disk(Product::imageDisk())->delete($old);
                }
            }
        });
        static::deleted(function (Banner $b) {
            Storage::disk(Product::imageDisk())->delete(array_filter([$b->image, $b->video]));
        });
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk(Product::imageDisk())->url($this->image) : null;
    }

    public function videoUrl(): ?string
    {
        return $this->video && $this->layout === 'fondo' ? Storage::disk(Product::imageDisk())->url($this->video) : null;
    }

    /** Lo que recibe el carrusel de resources/js/Pages/Home.jsx */
    public function toSlide(): array
    {
        return [
            'id' => $this->id,
            'kicker' => $this->kicker,
            'title' => $this->title,
            'title_accent' => $this->title_accent,
            'text' => $this->text,
            'cta' => filled($this->button_label) && filled($this->button_link)
                ? ['label' => $this->button_label, 'href' => $this->button_link]
                : null,
            'image' => $this->imageUrl(),
            'video' => $this->videoUrl(),
            'layout' => $this->layout,
            'tone' => $this->tone,
            'animation' => array_key_exists($this->animation, self::ANIMATIONS) ? $this->animation : 'ninguna',
        ];
    }
}
