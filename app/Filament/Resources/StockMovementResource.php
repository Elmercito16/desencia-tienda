<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Historial de solo lectura: quién movió el stock, cuándo y por qué */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $slug = 'movimientos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Inventario';

    protected static ?string $navigationLabel = 'Movimientos';

    protected static ?string $modelLabel = 'movimiento';

    protected static ?string $pluralModelLabel = 'movimientos de stock';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variant.product', 'order', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('variant.product.name')->label('Producto')
                    ->state(fn (StockMovement $r) => $r->variant ? $r->variant->label() : '—')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('variant.product',
                        fn ($p) => $p->whereLike('name', "%$search%")->orWhereLike('brand', "%$search%"))),
                TextColumn::make('quantity')->label('Cambio')->badge()
                    ->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '').$state)
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'danger'),
                TextColumn::make('stock_after')->label('Quedó en'),
                TextColumn::make('reason')->label('Motivo')->badge()
                    ->formatStateUsing(fn (string $state) => StockMovement::REASONS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'venta' => 'info',
                        'reposicion', 'inicial' => 'success',
                        'cancelacion' => 'warning',
                        'merma' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('order.code')->label('Pedido')->placeholder('—')
                    ->url(fn (StockMovement $r) => $r->order ? OrderResource::getUrl('view', ['record' => $r->order]) : null),
                TextColumn::make('user.name')->label('Usuario')->placeholder('Tienda web'),
                TextColumn::make('note')->label('Nota')->placeholder('—')->wrap(),
            ])
            ->filters([
                SelectFilter::make('reason')->label('Motivo')->options(StockMovement::REASONS),
                SelectFilter::make('variante')->label('Presentación')
                    ->attribute('product_variant_id')
                    ->searchable()
                    ->options(fn () => ProductVariant::with('product')->get()
                        ->sortBy(fn ($v) => $v->label())
                        ->mapWithKeys(fn ($v) => [$v->id => $v->label()])->all()),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListStockMovements::route('/')];
    }
}
