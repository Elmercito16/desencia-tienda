<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'pedidos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?string $modelLabel = 'pedido';

    protected static ?string $pluralModelLabel = 'pedidos';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // Los pedidos llegan desde la tienda
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', 'pendiente')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pedidos pendientes de pago';
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'pendiente' => 'warning',
            'pagado', 'preparando' => 'info',
            'enviado' => 'primary',
            'entregado' => 'success',
            'cancelado' => 'danger',
            default => 'gray',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cliente')->columns(2)->schema([
                TextEntry::make('customer_name')->label('Nombre'),
                TextEntry::make('phone')->label('Celular')->copyable(),
                TextEntry::make('email')->label('Correo')->copyable(),
                TextEntry::make('document')->label('DNI / CE')->placeholder('—'),
            ]),
            Section::make('Entrega y pago')->columns(2)->schema([
                TextEntry::make('shipping_zone')->label('Zona')->formatStateUsing(fn ($state) => Order::ZONES[$state] ?? $state),
                TextEntry::make('payment_method')->label('Pago')->formatStateUsing(fn ($state) => config("tienda.metodos_pago.$state", $state)),
                TextEntry::make('direccion')->label('Dirección')->columnSpanFull()
                    ->state(fn (Order $r) => $r->shipping_zone === 'recojo' ? 'Recojo en tienda'
                        : collect([$r->address, $r->district, $r->city, $r->department])->filter()->implode(', ')),
                TextEntry::make('reference')->label('Referencia')->placeholder('—'),
                TextEntry::make('notes')->label('Notas del cliente')->placeholder('—'),
            ]),
            Section::make('Productos')->columnSpanFull()->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('name')->label('Producto')->weight(FontWeight::Bold)
                        ->state(fn ($record) => ($record->type === 'combo' ? '[Combo] ' : '').$record->name),
                    TextEntry::make('detail')->label('Detalle'),
                    TextEntry::make('quantity')->label('Cant.'),
                    TextEntry::make('total')->label('Total')->money('PEN'),
                ]),
            ]),
            Section::make('Totales')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('subtotal')->money('PEN'),
                TextEntry::make('discount')->label('Descuento')->money('PEN')
                    ->helperText(fn (Order $r) => $r->coupon_code ? 'Cupón '.$r->coupon_code : null),
                TextEntry::make('shipping')->label('Envío')->money('PEN'),
                TextEntry::make('total')->money('PEN')->weight(FontWeight::Bold),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Pedido')->searchable()->weight(FontWeight::Bold)->copyable(),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('customer_name')->label('Cliente')->searchable(['customer_name', 'phone', 'email'])
                    ->description(fn (Order $r) => $r->phone),
                TextColumn::make('shipping_zone')->label('Entrega')->formatStateUsing(fn ($state) => Order::ZONES[$state] ?? $state),
                TextColumn::make('payment_method')->label('Pago')->formatStateUsing(fn ($state) => config("tienda.metodos_pago.$state", $state))
                    ->toggleable(),
                TextColumn::make('total')->money('PEN')->sortable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => static::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(Order::STATUSES)->multiple(),
                SelectFilter::make('shipping_zone')->label('Entrega')->options(Order::ZONES),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde')->label('Desde'),
                        DatePicker::make('hasta')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['hasta'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([
                ViewAction::make(),
                static::statusAction(),
                ActionGroup::make([static::labelsAction(), static::shippingSheetAction()])
                    ->label('Imprimir')->icon(Heroicon::OutlinedPrinter)->button()->color('gray'),
            ]);
    }

    /** Cambiar estado: pendiente → pagado → preparando → enviado → entregado */
    public static function statusAction(): Action
    {
        return Action::make('estado')
            ->label('Cambiar estado')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (Order $r) => $r->status !== 'cancelado')
            ->fillForm(fn (Order $r) => ['status' => $r->status])
            ->schema([
                Select::make('status')->label('Nuevo estado')->native(false)->required()
                    ->options(collect(Order::STATUSES)->except('cancelado')->all()),
            ])
            ->action(function (Order $record, array $data) {
                $record->update(['status' => $data['status']]);
                Notification::make()->title('Pedido '.$record->code.': '.Order::STATUSES[$data['status']])->success()->send();
            });
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancelar')
            ->label('Cancelar pedido')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $r) => $r->status !== 'cancelado')
            ->requiresConfirmation()
            ->modalDescription('El pedido pasará a "Cancelado" y todos sus productos vuelven al stock.')
            ->schema([TextInput::make('nota')->label('Motivo (opcional)')])
            ->action(function (Order $record, array $data) {
                $record->cancel($data['nota'] ?? null);
                Notification::make()->title('Pedido cancelado y stock devuelto')->success()->send();
            });
    }

    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')
            ->label('Escribir por WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Order $r) => $r->whatsappUrl())
            ->openUrlInNewTab();
    }

    /** Abre WhatsApp con el resumen completo del pedido ya escrito, para que el cliente confirme sus datos */
    /** Etiquetas para pegar en cada decant (nombre, casa, ml y fecha) */
    public static function labelsAction(): Action
    {
        return Action::make('etiquetas')
            ->label('Imprimir etiquetas')
            ->icon(Heroicon::OutlinedTag)
            ->color('gray')
            ->url(fn (Order $r) => route('orders.labels', $r))
            ->openUrlInNewTab();
    }

    /** Rótulo para la caja (datos para Shalom) y lista de empaque */
    public static function shippingSheetAction(): Action
    {
        return Action::make('hojaEnvio')
            ->label('Hoja de envío')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $r) => route('orders.shipping', $r))
            ->openUrlInNewTab();
    }

    public static function whatsappSummaryAction(): Action
    {
        return Action::make('whatsappResumen')
            ->label('Enviar resumen al cliente')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('success')
            ->url(fn (Order $r) => $r->whatsappUrl(summary: true))
            ->openUrlInNewTab();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
