<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $slug = 'secciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $navigationLabel = 'Secciones';

    protected static ?string $modelLabel = 'sección';

    protected static ?string $pluralModelLabel = 'secciones del catálogo';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Nombre')->required()->maxLength(80),
                TextInput::make('slug')->label('URL (slug)')->required()->unique(ignoreRecord: true)
                    ->helperText('Se usa en la dirección: /catalogo/decants-arabes'),
                Select::make('type')->label('Tipo')->options(['perfume' => 'Perfume (frasco)', 'decant' => 'Decant'])->required()->native(false),
                Select::make('origin')->label('Origen')->options(['disenador' => 'Diseñador', 'arabe' => 'Árabe'])->required()->native(false),
                TextInput::make('tagline')->label('Frase corta')->maxLength(120)->columnSpanFull(),
                Textarea::make('description')->label('Descripción')->rows(2)->columnSpanFull(),
                FileUpload::make('image')->label('Imagen de portada (opcional)')->image()->disk(Product::imageDisk())->directory('secciones'),
                TextInput::make('sort_order')->label('Orden')->numeric()->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Sección')->description(fn (Category $r) => $r->tagline),
                TextColumn::make('type')->label('Tipo')->badge()->formatStateUsing(fn ($state) => $state === 'decant' ? 'Decant' : 'Perfume'),
                TextColumn::make('origin')->label('Origen')->formatStateUsing(fn ($state) => $state === 'arabe' ? 'Árabe' : 'Diseñador'),
                TextColumn::make('products_count')->label('Productos')->counts('products'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
