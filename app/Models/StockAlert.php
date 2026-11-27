<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Un cliente que pidió que le avisen cuando vuelva el stock de un tamaño agotado */
class StockAlert extends Model
{
    protected $fillable = ['product_variant_id', 'name', 'phone', 'notified_at'];

    protected $casts = ['notified_at' => 'datetime'];

    /** Deja solo los 9 dígitos del celular ("+51 987 654 321" → "987654321") */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) === 11 && str_starts_with($digits, '51') ? substr($digits, 2) : $digits;
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Aún no se le avisa */
    public function scopePending(Builder $q): Builder
    {
        return $q->whereNull('notified_at');
    }

    /** Aún no se le avisa y ya hay stock: listo para escribirle */
    public function scopeReady(Builder $q): Builder
    {
        return $q->pending()->whereHas('variant', fn ($v) => $v->where('stock', '>', 0));
    }

    public function status(): string
    {
        return match (true) {
            $this->notified_at !== null => 'avisado',
            ($this->variant?->stock ?? 0) > 0 => 'listo',
            default => 'esperando',
        };
    }

    /** Chat de WhatsApp con el mensaje "ya llegó" listo para enviar */
    public function whatsappUrl(): string
    {
        $variant = $this->variant;
        $product = $variant->product;
        $isDecant = $product->category?->type === 'decant';
        $first = Str::of((string) $this->name)->trim()->before(' ')->toString();

        $msg = 'Hola'.($first !== '' ? " {$first}" : '').', te escribimos de '.config('tienda.nombre').'. '
            .'¡Ya llegó lo que esperabas! '
            ."{$product->brand} {$product->name} (".($isDecant ? 'decant ' : '')."{$variant->size_ml} ml) ya está disponible:\n"
            .route('product', $product->slug)
            ."\n\nSi lo quieres, puedes pedirlo en la página o responder este mensaje y te ayudamos.";

        return 'https://wa.me/51'.$this->phone.'?text='.rawurlencode($msg);
    }
}
