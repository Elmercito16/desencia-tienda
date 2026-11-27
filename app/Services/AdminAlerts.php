<?php

namespace App\Services;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\StockAlertResource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;

/** Avisos para la campanita del panel /admin (gratis: se guardan en la base de datos) */
class AdminAlerts
{
    public static function newOrder(Order $order): void
    {
        try {
            $count = $order->items->sum('quantity');
            $pago = config("tienda.metodos_pago.{$order->payment_method}", $order->payment_method);
            // Dirección relativa (/admin/pedidos/4): el aviso se guarda en la base, que comparten tu PC y
            // la web, así que no debe llevar el dominio de donde se creó (127.0.0.1 o onrender.com)
            $url = OrderResource::getUrl('view', ['record' => $order], isAbsolute: false, panel: 'admin');

            static::send(Notification::make()
                ->title("Nuevo pedido {$order->code}")
                ->body(sprintf(
                    '%s · S/ %s · %d %s · %s · %s',
                    $order->customer_name,
                    number_format((float) $order->total, 2),
                    $count,
                    $count === 1 ? 'producto' : 'productos',
                    $pago,
                    $order->city,
                ))
                ->icon(Heroicon::OutlinedShoppingBag)
                ->iconColor('success')
                ->actions([
                    Action::make('ver')->label('Ver pedido')->button()->url($url)->markAsRead(),
                ]));
        } catch (\Throwable $e) {
            // Un fallo en el aviso nunca debe impedir que el cliente haga su pedido
            Log::warning('No se pudo crear el aviso del pedido '.$order->code.': '.$e->getMessage());
        }
    }

    /** Volvió el stock de un tamaño que alguien esperaba ("Avísame cuando llegue") */
    public static function restocked(ProductVariant $variant): void
    {
        try {
            $waiting = $variant->stockAlerts()->pending()->count();
            if ($waiting === 0) {
                return;
            }

            $variant->loadMissing('product.category');
            $kind = $variant->product->category?->type === 'decant' ? 'decant ' : '';

            static::send(Notification::make()
                ->title('Llegó stock: '.$variant->product->brand.' '.$variant->product->name." ({$kind}{$variant->size_ml} ml)")
                ->body($waiting === 1
                    ? '1 cliente te pidió que le avises. Escríbele por WhatsApp.'
                    : "{$waiting} clientes te pidieron que les avises. Escríbeles por WhatsApp.")
                ->icon(Heroicon::OutlinedBellAlert)
                ->iconColor('warning')
                ->actions([
                    Action::make('ver')->label('Ver a quién avisar')->button()
                        ->url(StockAlertResource::getUrl('index', isAbsolute: false, panel: 'admin'))->markAsRead(),
                ]));
        } catch (\Throwable $e) {
            // Nunca debe impedir que se guarde el stock
            Log::warning("No se pudo crear el aviso de stock de la variante {$variant->id}: ".$e->getMessage());
        }
    }

    /**
     * notifyNow: se guarda al instante. sendToDatabase() lo mandaría a la cola de tareas
     * (QUEUE_CONNECTION=database) y no llegaría si no hay un "queue:work" funcionando.
     */
    private static function send(Notification $notification): void
    {
        foreach (User::where('is_admin', true)->get() as $admin) {
            $admin->notifyNow($notification->toDatabase());
        }
    }
}
