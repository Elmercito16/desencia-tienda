<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockAlertResource\Pages;
use App\Models\StockAlert;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** "Avísame cuando llegue": clientes que esperan un producto agotado */
class StockAlertResource extends Resource
{
    protected static ?string $model = StockAlert::class;

    protected static ?string $slug = 'avisos-de-stock';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Atención al cliente';

    protected static ?string $navigationLabel = 'Avísame cuando llegue';

    protected static ?string $modelLabel = 'aviso de stock';

    protected static ?string $pluralModelLabel = 'avísame cuando llegue';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false; // los crean los clientes desde la tienda
    }

    /** Número verde: clientes a los que ya puedes avisar (llegó el stock) */
    public static function getNavigationBadge(): ?string
    {
        $n = StockAlert::ready()->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Ya llegó el stock: clientes listos para avisar';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('variant.product.category'))
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('producto')->label('Producto')
                    ->state(fn (StockAlert $r) => $r->variant->product->brand.' '.$r->variant->product->name)
                    ->description(fn (StockAlert $r) => ($r->variant->product->category?->type === 'decant' ? 'Decant ' : 'Frasco ').$r->variant->size_ml.' ml')
                    ->weight('medium'),
                TextColumn::make('name')->label('Cliente')->placeholder('Sin nombre')
                    ->description(fn (StockAlert $r) => trim(chunk_split($r->phone, 3, ' ')))
                    ->searchable(['name', 'phone']),
                TextColumn::make('stock')->label('Stock hoy')
                    ->state(fn (StockAlert $r) => $r->variant->stock)
                    ->badge()->color(fn ($state) => $state > 0 ? 'success' : 'gray'),
                TextColumn::make('estado')->label('Estado')
                    ->state(fn (StockAlert $r) => $r->status())
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'listo' => 'Listo para avisar',
                        'avisado' => 'Avisado',
                        default => 'Esperando stock',
                    })
                    ->color(fn ($state) => match ($state) {
                        'listo' => 'success',
                        'avisado' => 'info',
                        default => 'gray',
                    })
                    ->description(fn (StockAlert $r) => $r->notified_at ? $r->notified_at->diffForHumans() : null),
                TextColumn::make('created_at')->label('Lo pidió')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('Avisar por WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
                    ->color('success')
                    ->button()
                    ->visible(fn (StockAlert $r) => $r->status() === 'listo')
                    // Pasa por la tienda para marcarlo como avisado y luego abre WhatsApp
                    ->url(fn (StockAlert $r) => route('stock-alerts.whatsapp', $r))
                    ->openUrlInNewTab(),
                Action::make('avisado')
                    ->label('Marcar avisado')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('gray')
                    ->visible(fn (StockAlert $r) => $r->notified_at === null)
                    ->action(fn (StockAlert $r) => $r->update(['notified_at' => now()])),
                DeleteAction::make()->label('Quitar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateHeading('Nadie está esperando stock')
            ->emptyStateDescription('Cuando un cliente pida "Avísame cuando llegue" en un producto agotado, aparecerá aquí.')
            ->emptyStateIcon(Heroicon::OutlinedBellAlert);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockAlerts::route('/'),
        ];
    }
}
