<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $slug = 'cupones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Cupones';

    protected static ?string $modelLabel = 'cupón';

    protected static ?string $pluralModelLabel = 'cupones';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('code')->label('Código')->placeholder('VERANO15')->required()->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn ($state) => strtoupper(trim($state))),
                Select::make('type')->label('Tipo')->native(false)->required()
                    ->options(['percent' => 'Porcentaje (%)', 'fixed' => 'Monto fijo (S/)'])->live(),
                TextInput::make('value')->label('Valor')->numeric()->required()->minValue(0)
                    ->suffix(fn ($get) => $get('type') === 'percent' ? '%' : 'S/'),
                TextInput::make('min_subtotal')->label('Compra mínima')->numeric()->prefix('S/')->default(0),
                DateTimePicker::make('expires_at')->label('Vence (opcional)'),
                Toggle::make('is_active')->label('Activo')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Código')->copyable()->searchable(),
            TextColumn::make('valor')->label('Descuento')
                ->state(fn (Coupon $r) => $r->type === 'percent' ? rtrim(rtrim(number_format($r->value, 2), '0'), '.').'%' : 'S/ '.number_format($r->value, 2)),
            TextColumn::make('min_subtotal')->label('Compra mínima')->money('PEN'),
            TextColumn::make('usos')->label('Usos')
                ->state(fn (Coupon $r) => \App\Models\Order::where('coupon_code', $r->code)->where('status', '!=', 'cancelado')->count()),
            TextColumn::make('expires_at')->label('Vence')->dateTime('d/m/Y')->placeholder('Sin vencimiento'),
            ToggleColumn::make('is_active')->label('Activo'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
