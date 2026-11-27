<?php

namespace App\Filament\Resources\StockAlertResource\Pages;

use App\Filament\Resources\StockAlertResource;
use App\Models\StockAlert;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStockAlerts extends ListRecords
{
    protected static string $resource = StockAlertResource::class;

    public function getSubheading(): ?string
    {
        return 'Clientes que pidieron que les avises cuando vuelva un producto agotado. Al reponer stock te llega un aviso en la campanita.';
    }

    public function getTabs(): array
    {
        return [
            'listos' => Tab::make('Listos para avisar')
                ->badge(StockAlert::ready()->count() ?: null)->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->ready()),
            'esperando' => Tab::make('Esperando stock')
                ->modifyQueryUsing(fn (Builder $query) => $query->pending()->whereHas('variant', fn ($v) => $v->where('stock', '<=', 0))),
            'avisados' => Tab::make('Avisados')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('notified_at')),
            'todos' => Tab::make('Todos'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        // Si hay a quién avisar, abre ahí; si no, muestra a los que esperan
        return StockAlert::ready()->exists() ? 'listos' : 'esperando';
    }
}
