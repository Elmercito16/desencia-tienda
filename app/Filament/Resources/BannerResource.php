<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BannerResource\Pages;
use App\Models\Banner;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Carrusel de la página de inicio: fotos, textos y botón de cada banner */
class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static ?string $slug = 'banners';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Banners del inicio';

    protected static ?string $modelLabel = 'banner';

    protected static ?string $pluralModelLabel = 'banners del inicio';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Foto')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('layout')->label('Cómo se muestra la foto')
                        ->options(Banner::LAYOUTS)->default('producto')->required()->native(false)->live(),
                    Select::make('tone')->label('Color de fondo')
                        ->options(Banner::TONES)->default('oud')->required()->native(false)
                        ->visible(fn (Get $get) => $get('layout') !== 'fondo'),
                    FileUpload::make('image')
                        ->label('Imagen')
                        ->helperText(fn (Get $get) => $get('layout') === 'fondo'
                            ? 'Horizontal, mínimo 1920 × 800 px. Se oscurece un poco para que el texto se lea.'
                            : 'PNG o WEBP con fondo transparente, unos 1000 × 1000 px. Si no subes foto se dibujan dos frascos.')
                        ->image()
                        ->imageEditor()
                        ->disk(Product::imageDisk())
                        ->directory('banners')
                        ->maxSize(5120)
                        ->columnSpanFull(),
                ]),

            Section::make('Movimiento')
                ->description('Cómo se mueve la foto mientras se ve el banner. Los textos siempre aparecen con una entrada suave.')
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('animation')->label('Efecto')
                        ->options(Banner::ANIMATIONS)
                        ->icons([
                            'flotar' => Heroicon::OutlinedArrowsUpDown,
                            'zoom' => Heroicon::OutlinedMagnifyingGlassPlus,
                            'deslizar' => Heroicon::OutlinedArrowLongLeft,
                            'brillo' => Heroicon::OutlinedSparkles,
                            'girar' => Heroicon::OutlinedArrowPath,
                            'ninguna' => Heroicon::OutlinedPause,
                        ])
                        ->default('flotar')->inline()->required()->live()
                        ->helperText(fn (Get $get) => Banner::ANIMATION_HELP[$get('animation')] ?? null),
                    FileUpload::make('video')
                        ->label('Video de fondo (opcional)')
                        ->helperText('MP4 o WEBM corto (5 a 15 segundos), horizontal y de hasta 12 MB. Se reproduce en bucle y sin sonido. La imagen de arriba se muestra mientras carga y en celulares que no reproducen videos automáticamente.')
                        ->acceptedFileTypes(['video/mp4', 'video/webm'])
                        ->disk(Product::imageDisk())
                        ->directory('banners')
                        ->maxSize(12288)
                        ->visible(fn (Get $get) => $get('layout') === 'fondo'),
                ]),

            Section::make('Textos')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('kicker')->label('Texto pequeño superior')->placeholder('Perfumes árabes')->maxLength(60),
                    TextInput::make('title')->label('Título')->placeholder('Intensos, dulces')->required()->maxLength(60),
                    TextInput::make('title_accent')->label('Segunda línea (cursiva dorada)')->placeholder('y de larga duración.')->maxLength(60),
                    Textarea::make('text')->label('Descripción')->rows(2)->maxLength(300)->columnSpanFull(),
                    TextInput::make('button_label')->label('Texto del botón')->placeholder('Comprar ahora')->maxLength(40),
                    TextInput::make('button_link')->label('Enlace del botón')
                        ->placeholder('/catalogo/perfumes-arabes')
                        ->helperText('Una página de la tienda (empieza con /) o una dirección completa (https://…)')
                        ->regex('/^(\/[^\s]*|https?:\/\/[^\s]+)$/')
                        ->requiredWith('button_label')
                        ->maxLength(255),
                ]),

            Section::make('Publicación')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_active')->label('Visible en el inicio')->default(true),
                    TextInput::make('sort_order')->label('Orden')->numeric()->integer()->default(0)
                        ->helperText('También puedes arrastrarlos en la lista'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('')->disk(Product::imageDisk())->height(56),
                TextColumn::make('title')->label('Banner')
                    ->formatStateUsing(fn (Banner $r) => trim($r->title.' '.$r->title_accent))
                    ->description(fn (Banner $r) => $r->kicker),
                TextColumn::make('layout')->label('Foto')->badge()->color('gray')
                    ->formatStateUsing(fn ($state, Banner $r) => ($state === 'fondo' ? 'De fondo' : 'A la derecha').($r->video && $state === 'fondo' ? ' · video' : '')),
                TextColumn::make('animation')->label('Movimiento')->badge()->color('warning')
                    ->formatStateUsing(fn ($state) => Banner::ANIMATIONS[$state] ?? 'Sin movimiento'),
                TextColumn::make('button_link')->label('Enlace')->placeholder('—')->toggleable(),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->emptyStateHeading('Aún no hay banners')
            ->emptyStateDescription('Mientras no crees ninguno, el inicio muestra los dos banners de ejemplo.')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBanners::route('/'),
            'create' => Pages\CreateBanner::route('/create'),
            'edit' => Pages\EditBanner::route('/{record}/edit'),
        ];
    }
}
