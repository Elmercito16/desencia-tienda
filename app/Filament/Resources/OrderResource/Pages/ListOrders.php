<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'pendientes' => Tab::make('Por cobrar')
                ->badge(Order::where('status', 'pendiente')->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pendiente')),
            'por_enviar' => Tab::make('Por preparar / enviar')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['pagado', 'preparando'])),
            'enviados' => Tab::make('Enviados')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'enviado')),
            'cerrados' => Tab::make('Entregados y cancelados')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['entregado', 'cancelado'])),
        ];
    }
}
