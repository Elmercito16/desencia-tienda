<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Product;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Reseñas de clientes que aparecen en el inicio */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $slug = 'resenas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Reseñas de clientes';

    protected static ?string $modelLabel = 'reseña';

    protected static ?string $pluralModelLabel = 'reseñas de clientes';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cliente')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    FileUpload::make('photo')
                        ->label('Foto o ícono del cliente')
                        ->helperText('Opcional. Cuadrada, unos 300 × 300 px. Si no subes ninguna se muestran sus iniciales.')
                        ->image()
                        ->avatar()
                        ->imageEditor()
                        ->circleCropper()
                        ->disk(Product::imageDisk())
                        ->directory('resenas')
                        ->maxSize(3072)
                        ->columnSpanFull(),
                    TextInput::make('name')->label('Nombre')->placeholder('María G.')->required()->maxLength(60),
                    TextInput::make('city')->label('Ciudad')->placeholder('Arequipa')->maxLength(60),
                ]),

            Section::make('Reseña')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Textarea::make('comment')->label('Lo que dijo el cliente')->rows(4)->required()->maxLength(600)->columnSpanFull(),
                    TextInput::make('purchase')->label('Qué compró (opcional)')->placeholder('Decant Khamrah 10 ml')->maxLength(80)->columnSpanFull(),
                    ToggleButtons::make('rating')->label('Valoración')
                        ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                        ->default(5)->inline()->required(),
                    ToggleButtons::make('rating_icon')->label('Mostrar la valoración con')
                        ->options(Testimonial::ICONS)
                        ->icons(['perfume' => Heroicon::OutlinedBeaker, 'decant' => Heroicon::OutlinedEyeDropper])
                        ->default('perfume')->inline()->required(),
                ]),

            Section::make('Publicación')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_active')->label('Visible en la tienda')->default(true),
                    TextInput::make('sort_order')->label('Orden')->numeric()->integer()->default(0)
                        ->helperText('También puedes arrastrarlas en la lista'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('photo')->label('')->disk(Product::imageDisk())->circular()->height(44),
                TextColumn::make('name')->label('Cliente')->searchable()
                    ->description(fn (Testimonial $r) => $r->city),
                TextColumn::make('comment')->label('Reseña')->limit(70)->wrap(),
                TextColumn::make('rating')->label('Valoración')
                    ->formatStateUsing(fn (Testimonial $r) => $r->rating.' / 5 '.($r->rating_icon === 'decant' ? 'decants' : 'frascos'))
                    ->badge()->color('warning'),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->emptyStateHeading('Aún no hay reseñas')
            ->emptyStateDescription('Agrega la primera con el botón "Nueva reseña". Mientras no haya ninguna visible, la sección no aparece en el inicio.')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
