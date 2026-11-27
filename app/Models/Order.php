<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\BestSellers;
use App\Services\Inventory;
use App\Services\PaymentInfo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'code', 'customer_name', 'email', 'phone', 'document', 'shipping_zone', 'department', 'city',
        'district', 'address', 'reference', 'payment_method', 'notes', 'coupon_code',
        'subtotal', 'discount', 'shipping', 'total', 'status',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'discount' => 'float',
        'shipping' => 'float',
        'total' => 'float',
    ];

    public const STATUSES = [
        'pendiente' => 'Pendiente de pago',
        'pagado' => 'Pagado',
        'preparando' => 'Preparando',
        'enviado' => 'Enviado',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    public const ZONES = ['lima' => 'Lima', 'provincia' => 'Provincia', 'recojo' => 'Recojo'];

    protected static function booted(): void
    {
        // Al marcar un pedido como pagado (o cancelarlo) se actualizan los "Más vendidos"
        static::updated(fn (Order $order) => BestSellers::orderChanged($order));
    }

    /** Cancela el pedido y devuelve al inventario todo lo que se había descontado */
    public function cancel(?string $note = null): void
    {
        DB::transaction(function () use ($note) {
            // Se vuelve a leer el pedido con bloqueo: si dos personas cancelan a la vez,
            // la segunda espera, ve "cancelado" y no devuelve el stock dos veces.
            $locked = static::whereKey($this->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'cancelado') {
                $this->status = $locked?->status ?? $this->status;

                return;
            }

            foreach ($locked->items as $item) {
                $variantIds = $item->type === 'combo'
                    ? array_column($item->meta['selections'] ?? [], 'variant_id')
                    : [$item->product_variant_id];

                foreach (array_filter($variantIds) as $vid) {
                    if ($v = ProductVariant::whereKey($vid)->lockForUpdate()->first()) {
                        Inventory::adjust($v, $item->quantity, 'cancelacion', $this, $note);
                    }
                }
            }
            $this->update(['status' => 'cancelado']);
        });
    }

    /**
     * Resumen del pedido en texto para WhatsApp (productos, totales, pago y datos de entrega),
     * para que el cliente revise que todo esté correcto. Los *asteriscos* se ven en negrita en WhatsApp.
     */
    public function summaryText(): string
    {
        $tienda = config('tienda');
        $money = fn ($n) => 'S/ '.number_format((float) $n, 2);

        $lines = ["*Pedido {$this->code}*", ''];
        foreach ($this->items as $item) {
            $detail = $item->detail ? ' ('.Str::limit($item->detail, 110).')' : '';
            $lines[] = "• {$item->quantity} × {$item->name}{$detail}: {$money($item->total)}";
        }

        $lines[] = '';
        $lines[] = "Subtotal: {$money($this->subtotal)}";
        if ($this->discount > 0) {
            $lines[] = 'Descuento'.($this->coupon_code ? " ({$this->coupon_code})" : '').": −{$money($this->discount)}";
        }
        $lines[] = 'Envío por Shalom: '.($this->shipping > 0 ? $money($this->shipping) : 'Gratis');
        $lines[] = "*Total: {$money($this->total)}*";
        $lines[] = 'Pago: '.($tienda['metodos_pago'][$this->payment_method] ?? $this->payment_method);

        $lines[] = '';
        $lines[] = '*Datos de entrega*';
        $lines[] = 'Nombre: '.$this->customer_name.($this->document ? " · DNI/CE {$this->document}" : '');
        $lines[] = "Celular: {$this->phone}";
        $place = implode(', ', array_filter([$this->district, $this->city, $this->department]));
        if ($place) {
            $lines[] = "Destino: {$place}";
        }
        if ($this->address) {
            $lines[] = "Agencia Shalom / dirección: {$this->address}";
        }
        if ($this->reference) {
            $lines[] = "Referencia: {$this->reference}";
        }
        if ($this->notes) {
            $lines[] = 'Notas: '.Str::limit($this->notes, 200);
        }

        $lines[] = '';
        $lines[] = 'Ver pedido: '.route('order', $this->code);

        return implode("\n", $lines);
    }

    /** Lo que ve el cliente en la página de confirmación */
    public function toPublicArray(): array
    {
        $tienda = config('tienda');
        // El cliente nos envía su pedido completo: así revisa sus datos antes de mandarlo y le queda guardado en su chat
        $msg = "Hola {$tienda['nombre']}, acabo de hacer este pedido:\n\n".$this->summaryText()
            ."\n\nRevisé mis datos y están correctos. Les envío la constancia de pago.";

        return [
            'code' => $this->code,
            'status' => $this->status,
            'status_label' => self::STATUSES[$this->status] ?? $this->status,
            'customer_name' => $this->customer_name,
            'shipping_zone' => $this->shipping_zone,
            'payment_method' => $this->payment_method,
            'payment_label' => $tienda['metodos_pago'][$this->payment_method] ?? $this->payment_method,
            // Número de Yape con QR, o cuenta y CCI (se editan en /admin → Ventas → Datos de pago)
            'payment' => PaymentInfo::forMethod($this->payment_method),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping' => $this->shipping,
            'total' => $this->total,
            'created_at' => $this->created_at?->toIso8601String(),
            'items' => $this->items->map->only(['type', 'name', 'detail', 'quantity', 'unit_price', 'total'])->values()->all(),
            // Datos de entrega para que el cliente los revise (el DNI se muestra parcialmente)
            'delivery' => [
                'name' => $this->customer_name,
                'document' => $this->document ? str_repeat('•', max(0, strlen($this->document) - 3)).substr($this->document, -3) : null,
                'phone' => $this->phone,
                'place' => implode(', ', array_filter([$this->district, $this->city, $this->department])),
                'address' => $this->address,
                'reference' => $this->reference,
            ],
            'whatsapp_url' => 'https://wa.me/'.$tienda['whatsapp'].'?text='.rawurlencode($msg),
        ];
    }

    /** Chat de WhatsApp con el cliente (desde el panel). Con $summary = true, el mensaje lleva el resumen para que confirme sus datos */
    public function whatsappUrl(bool $summary = false): string
    {
        $phone = preg_replace('/\D/', '', $this->phone);
        if (strlen($phone) === 9) {
            $phone = '51'.$phone;
        }

        $nombre = config('tienda.nombre');
        $first = Str::of($this->customer_name)->trim()->before(' ');
        $msg = $summary
            ? "Hola {$first}, te escribimos de {$nombre}. Este es el resumen de tu pedido:\n\n".$this->summaryText()
                ."\n\n¿Nos confirmas que tus datos están correctos? Apenas confirmemos tu pago lo enviamos por Shalom."
            : "Hola {$first}, te escribimos de {$nombre} por tu pedido {$this->code}.";

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($msg);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function newCode(): string
    {
        do {
            $code = 'DES-'.strtoupper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }
}
