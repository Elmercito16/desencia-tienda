<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InventoryResource;
use App\Models\ProductVariant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Por reponer';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductVariant::query()->with('product')->whereHas('product', fn ($q) => $q->where('is_active', true))->lowStock()->orderBy('stock'))
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn () => InventoryResource::getUrl('index'))
            ->emptyStateHeading('Todo el stock está en orden')
            ->columns([
                TextColumn::make('product.name')->label('Producto')->description(fn (ProductVariant $r) => $r->product->brand),
                TextColumn::make('size_ml')->label('Tamaño')->suffix(' ml'),
                TextColumn::make('stock')->label('Stock')->badge()
                    ->color(fn (int $state) => $state <= 0 ? 'danger' : 'warning')
                    ->formatStateUsing(fn (int $state) => $state <= 0 ? 'Agotado' : $state.' u.'),
            ]);
    }
}
