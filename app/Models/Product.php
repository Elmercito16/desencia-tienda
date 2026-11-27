<?php

namespace App\Models;

use App\Services\Families;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'brand', 'gender', 'family', 'family_groups', 'notes', 'color',
        'description', 'image', 'gallery', 'is_best_seller', 'is_featured', 'is_active',
    ];

    protected $casts = [
        'is_best_seller' => 'boolean',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'units_sold' => 'integer', // lo calcula App\Services\BestSellers con las ventas pagadas
        'family_groups' => 'array', // ['dulce', 'oriental'] → filtro "Familia olfativa" de la tienda
        'gallery' => 'array', // más fotos (decant, caja, empaque…), en orden
    ];

    protected static function booted(): void
    {
        // Si el slug queda vacío, se genera solo: "lattafa-khamrah" o "lattafa-khamrah-decant"
        static::saving(function (Product $p) {
            // Familia para el filtro: la elegida en el panel; si no hay, se deduce del texto ("Ámbar dulce")
            $groups = Families::normalize($p->family_groups);
            $p->family_groups = $groups ?: (Families::groupsOf($p->family) ?: null);

            if (blank($p->slug)) {
                $isDecant = Category::whereKey($p->category_id)->value('type') === 'decant';
                $base = Str::slug($p->brand.' '.$p->name.($isDecant ? ' decant' : ''));
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $p->id)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $p->slug = $slug;
            }
        });

        // No dejar fotos sueltas: al cambiar o quitar fotos (o borrar el producto) se eliminan los archivos,
        // salvo que los use otro producto (el decant creado con "Crear decant" comparte la foto del frasco)
        static::updated(function (Product $p) {
            $before = array_filter([$p->getOriginal('image'), ...(array) $p->getOriginal('gallery')]);
            $now = array_filter([$p->image, ...(array) $p->gallery]);
            static::deleteUnusedFiles(array_diff($before, $now), $p->id);
        });
        static::deleted(function (Product $p) {
            static::deleteUnusedFiles(array_filter([$p->image, ...(array) $p->gallery]), $p->id);
        });
    }

    private static function deleteUnusedFiles(array $paths, int $exceptId): void
    {
        foreach (array_unique($paths) as $path) {
            $used = static::where('id', '!=', $exceptId)
                ->where(fn ($q) => $q->where('image', $path)->orWhereJsonContains('gallery', $path))
                ->exists();
            if (! $used) {
                Storage::disk(static::imageDisk())->delete($path);
            }
        }
    }

    /**
     * Todas las fotos para la galería de la ficha: la principal primero y luego las demás.
     * Si el producto no tiene galería propia, usa la de su versión en frasco o decant.
     */
    public function galleryUrls(): array
    {
        $paths = array_values(array_unique(array_filter([
            $this->imagePath(),
            ...((array) $this->gallery ?: static::sharedGalleries()[static::imageKey($this->brand, $this->name)] ?? []),
        ])));

        return array_map(fn ($path) => Storage::disk(static::imageDisk())->url($path), $paths);
    }

    /** Galerías de todos los productos por marca y nombre (una sola consulta por petición) */
    private static function sharedGalleries(): array
    {
        return once(fn () => static::whereNotNull('gallery')->orderBy('id')->get(['brand', 'name', 'gallery'])
            ->filter(fn (Product $p) => ! empty($p->gallery))
            ->mapWithKeys(fn (Product $p) => [static::imageKey($p->brand, $p->name) => $p->gallery])
            ->all());
    }

    /**
     * Disco de fotos y videos de toda la tienda (config tienda.disco_fotos, IMAGES_DISK en el .env):
     * 'public' = el servidor (storage/app/public, se ven en /storage/...), 'supabase' = Supabase Storage.
     * En la base solo se guarda la ruta relativa (productos/abc.jpg), así que cambiar de disco no toca los datos.
     */
    public static function imageDisk(): string
    {
        return config('tienda.disco_fotos', 'public');
    }

    /**
     * Foto del producto. Si no tiene, usa la de su versión en frasco o en decant
     * (misma marca y nombre): así basta subir la foto una sola vez.
     */
    public function imageUrl(): ?string
    {
        $image = $this->imagePath();

        return $image ? Storage::disk(static::imageDisk())->url($image) : null;
    }

    /** Ruta de la foto dentro del disco (la propia o la de su versión en frasco/decant) */
    public function imagePath(): ?string
    {
        return $this->image ?: static::sharedImages()[static::imageKey($this->brand, $this->name)] ?? null;
    }

    /** Fotos de todos los productos por marca y nombre (una sola consulta por petición) */
    private static function sharedImages(): array
    {
        return once(fn () => static::whereNotNull('image')->where('image', '!=', '')
            ->orderBy('id')->get(['brand', 'name', 'image'])
            ->mapWithKeys(fn (Product $p) => [static::imageKey($p->brand, $p->name) => $p->image])
            ->all());
    }

    private static function imageKey(?string $brand, ?string $name): string
    {
        return mb_strtolower(trim((string) $brand).'|'.trim((string) $name));
    }

    /** Productos relacionados: misma categoría, primero los de la misma familia o marca */
    public function related(int $limit = 4)
    {
        return static::active()->where('category_id', $this->category_id)
            ->where('id', '!=', $this->id)
            ->with(['category', 'variants'])
            ->orderByRaw('CASE WHEN family = ? OR brand = ? THEN 0 ELSE 1 END', [$this->family, $this->brand])
            ->limit($limit)->get();
    }

    /** Su versión en frasco o en decant (misma marca y nombre), si existe */
    public function twin(): ?self
    {
        return static::active()->where('id', '!=', $this->id)
            ->where('brand', $this->brand)->where('name', $this->name)
            ->with(['category', 'variants'])->first();
    }

    public function totalStock(): int
    {
        return (int) $this->variants->sum('stock');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size_ml');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOnSale(Builder $q): Builder
    {
        return $q->whereHas('variants', fn ($v) => $v->whereNotNull('sale_price'));
    }
}
