<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos pedidos';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Order $r) => OrderResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('code')->label('Pedido'),
                TextColumn::make('created_at')->label('Fecha')->since(),
                TextColumn::make('customer_name')->label('Cliente'),
                TextColumn::make('total')->money('PEN'),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => OrderResource::statusColor($state)),
            ]);
    }
}
