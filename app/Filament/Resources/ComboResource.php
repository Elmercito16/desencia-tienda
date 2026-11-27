<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComboResource\Pages;
use App\Models\Category;
use App\Models\Combo;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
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

class ComboResource extends Resource
{
    protected static ?string $model = Combo::class;

    protected static ?string $slug = 'combos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Combos decant';

    protected static ?string $modelLabel = 'combo';

    protected static ?string $pluralModelLabel = 'combos';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nombre')->placeholder('Trío Árabe')->required(),
                TextInput::make('slug')->label('URL (slug)')->placeholder('combo-arabe-x3')->required()->unique(ignoreRecord: true)
                    ->notIn(['libre'])->validationMessages(['not_in' => 'La dirección "libre" está reservada para el combo libre.']),
                Textarea::make('description')->label('Descripción')->rows(2)->columnSpanFull(),
                TextInput::make('decant_count')->label('Cantidad de decants')->numeric()->integer()->minValue(2)->maxValue(10)->required(),
                TextInput::make('size_ml')->label('Tamaño de cada decant')->numeric()->suffix('ml')->required()
                    ->helperText('Solo podrán elegirse decants que tengan este tamaño con stock.'),
                TextInput::make('price')->label('Precio del combo')->numeric()->prefix('S/')->required(),
                TextInput::make('badge')->label('Etiqueta')->placeholder('Ahorra S/ 9')->maxLength(40),
                CheckboxList::make('category_slugs')->label('¿De qué secciones se pueden elegir?')
                    ->options(fn () => Category::where('type', 'decant')->orderBy('sort_order')->pluck('name', 'slug')->all())
                    ->required()->columnSpanFull(),
                Toggle::make('is_active')->label('Activo en la tienda')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('price')
            ->columns([
                TextColumn::make('name')->label('Combo')->description(fn (Combo $r) => $r->description),
                TextColumn::make('contenido')->label('Contenido')->state(fn (Combo $r) => "{$r->decant_count} × {$r->size_ml} ml"),
                TextColumn::make('price')->label('Precio')->money('PEN')->sortable(),
                TextColumn::make('badge')->label('Etiqueta')->badge()->placeholder('—'),
                ToggleColumn::make('is_active')->label('Activo'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCombos::route('/'),
            'create' => Pages\CreateCombo::route('/create'),
            'edit' => Pages\EditCombo::route('/{record}/edit'),
        ];
    }
}
