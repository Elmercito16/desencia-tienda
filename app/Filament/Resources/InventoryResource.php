<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryResource\Pages;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\Inventory;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/** Vista de inventario: una fila por cada tamaño (frasco 100 ml, decant 5 ml, etc.) */
class InventoryResource extends Resource
{
    protected static ?string $model = ProductVariant::class;

    protected static ?string $slug = 'inventario';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Inventario';

    protected static ?string $navigationLabel = 'Stock';

    protected static ?string $modelLabel = 'presentación';

    protected static ?string $pluralModelLabel = 'stock';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // Los tamaños se crean dentro de cada producto
    }

    public static function getNavigationBadge(): ?string
    {
        $n = ProductVariant::lowStock()->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Presentaciones con stock bajo o agotadas';
    }

    public static function table(Table $table): Table
    {
        $low = config('tienda.stock_bajo', 5);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product.category')->whereHas('product'))
            ->defaultSort('stock')
            ->columns([
                ImageColumn::make('product.image')->label('')->disk(Product::imageDisk())->square(),
                TextColumn::make('product.name')->label('Producto')
                    ->description(fn (ProductVariant $r) => $r->product->brand)
                    ->searchable(['name', 'brand']),
                TextColumn::make('product.category.name')->label('Sección')->badge()->color('gray'),
                TextColumn::make('size_ml')->label('Tamaño')->suffix(' ml')->sortable(),
                TextColumn::make('stock')->label('Stock')->sortable()->badge()
                    ->color(fn (int $state) => $state <= 0 ? 'danger' : ($state <= $low ? 'warning' : 'success'))
                    ->formatStateUsing(fn (int $state) => $state <= 0 ? 'Agotado' : $state.' u.'),
                TextColumn::make('price')->label('Precio')->money('PEN')->sortable(),
                TextColumn::make('sale_price')->label('Oferta')->money('PEN')->placeholder('—'),
                TextColumn::make('valor')->label('Valor en stock')
                    ->state(fn (ProductVariant $r) => $r->stock * $r->finalPrice())->money('PEN')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Último cambio')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('categoria')->label('Sección')
                    ->relationship('product.category', 'name'),
                Filter::make('stock_bajo')->label("Stock bajo (≤ $low)")->toggle()
                    ->query(fn (Builder $query) => $query->where('stock', '<=', $low)),
                Filter::make('agotado')->label('Agotados')->toggle()
                    ->query(fn (Builder $query) => $query->where('stock', '<=', 0)),
            ])
            ->recordActions([
                Action::make('reponer')
                    ->label('Reponer')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('success')
                    ->modalHeading(fn (ProductVariant $r) => 'Reponer '.$r->label())
                    ->schema([
                        TextInput::make('cantidad')->label('Unidades que ingresan')->numeric()->integer()->minValue(1)->required(),
                        TextInput::make('nota')->label('Nota (opcional)')->placeholder('Ej.: compra al proveedor, nuevo frasco decantado'),
                    ])
                    ->action(function (ProductVariant $record, array $data) {
                        Inventory::adjust($record, (int) $data['cantidad'], 'reposicion', null, $data['nota'] ?? null);
                        Notification::make()->title("Stock actualizado: {$record->stock} unidades")->success()->send();
                    }),
                Action::make('ajustar')
                    ->label('Ajustar')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('gray')
                    ->modalHeading(fn (ProductVariant $r) => 'Ajustar '.$r->label())
                    ->modalDescription('Usa esto tras un conteo físico o si algo se rompió o perdió.')
                    ->fillForm(fn (ProductVariant $r) => ['stock' => $r->stock, 'motivo' => 'ajuste'])
                    ->schema([
                        TextInput::make('stock')->label('Stock real')->numeric()->integer()->minValue(0)->required(),
                        Select::make('motivo')->label('Motivo')->native(false)->required()
                            ->options(['ajuste' => 'Conteo / ajuste manual', 'merma' => 'Merma, rotura o pérdida']),
                        TextInput::make('nota')->label('Nota (opcional)'),
                    ])
                    ->action(function (ProductVariant $record, array $data) {
                        Inventory::setTo($record, (int) $data['stock'], $data['motivo'], $data['nota'] ?? null);
                        Notification::make()->title('Stock ajustado')->success()->send();
                    }),
                Action::make('historial')
                    ->label('Historial')
                    ->icon(Heroicon::OutlinedClock)
                    ->color('gray')
                    ->url(fn (ProductVariant $r) => StockMovementResource::getUrl('index', ['filters' => ['variante' => ['value' => $r->id]]])),
            ])
            ->toolbarActions([
                BulkAction::make('reponerVarios')
                    ->label('Reponer seleccionados')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->schema([
                        TextInput::make('cantidad')->label('Unidades a sumar a cada uno')->numeric()->integer()->minValue(1)->required(),
                        TextInput::make('nota')->label('Nota (opcional)'),
                    ])
                    ->action(function (Collection $records, array $data) {
                        $records->each(fn (ProductVariant $v) => Inventory::adjust($v, (int) $data['cantidad'], 'reposicion', null, $data['nota'] ?? null));
                        Notification::make()->title($records->count().' presentaciones repuestas')->success()->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListInventory::route('/')];
    }
}
