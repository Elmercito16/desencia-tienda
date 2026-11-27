<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Category;
use App\Models\Product;
use App\Services\BestSellers;
use App\Services\Families;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $slug = 'productos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Catálogo';

    protected static ?string $navigationLabel = 'Perfumes y decants';

    protected static ?string $modelLabel = 'producto';

    protected static ?string $pluralModelLabel = 'perfumes y decants';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('category_id')
                        ->label('Sección del catálogo')
                        ->relationship('category', 'name', fn (Builder $query) => $query->orderBy('sort_order'))
                        ->required()
                        ->live()
                        ->native(false),
                    Select::make('gender')
                        ->label('Género')
                        ->options(['hombre' => 'Hombre', 'mujer' => 'Mujer', 'unisex' => 'Unisex'])
                        ->default('unisex')
                        ->required()
                        ->native(false),
                    TextInput::make('brand')->label('Marca')->placeholder('Lattafa')->required()->maxLength(80),
                    TextInput::make('name')->label('Nombre del perfume')->placeholder('Khamrah')->required()->maxLength(120),
                    // Filtro "Familia olfativa" de la tienda. Los grupos están en config/tienda.php → familias
                    ToggleButtons::make('family_groups')
                        ->label('Familia olfativa')
                        ->helperText('Marca una o varias. Así aparece en el filtro de la tienda (por ejemplo, un ámbar dulce es Dulce y Oriental).')
                        ->options(Families::options())
                        ->multiple()
                        ->inline()
                        ->required()
                        ->validationMessages(['required' => 'Elige al menos una familia olfativa.'])
                        ->columnSpanFull(),
                    TextInput::make('family')->label('Cómo describirla (opcional)')->placeholder('Ámbar dulce')->maxLength(80)
                        ->helperText('Se muestra en la ficha del perfume. Si lo dejas vacío, se muestran las familias marcadas.')
                        ->datalist(fn () => Product::query()->whereNotNull('family')->distinct()->orderBy('family')->pluck('family')->all()),
                    TextInput::make('notes')->label('Notas principales')->placeholder('Canela · Dátiles · Praliné')->maxLength(160),
                    Textarea::make('description')->label('Descripción')->rows(3)->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('URL (slug)')
                        ->helperText('Déjalo vacío y se genera solo, por ejemplo: lattafa-khamrah-decant')
                        ->unique(ignoreRecord: true)
                        ->maxLength(160)
                        ->columnSpanFull(),
                ]),

            Section::make('Foto')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    FileUpload::make('image')
                        ->label('Imagen del producto')
                        ->helperText('JPG, PNG o WEBP de hasta 4 MB. Ideal: fondo claro, formato cuadrado.')
                        ->image()
                        ->imageEditor()
                        ->disk(Product::imageDisk())
                        ->directory('productos')
                        ->maxSize(4096),
                    // Más fotos para la galería de la ficha (el decant, la caja, el empaque…)
                    FileUpload::make('gallery')
                        ->label('Más fotos (galería)')
                        ->helperText('Hasta 8 fotos: el decant, la caja, el empaque, el perfume en uso… Arrástralas para ordenarlas. La foto de arriba sigue siendo la principal.')
                        ->image()
                        ->imageEditor()
                        ->multiple()
                        ->reorderable()
                        ->appendFiles()
                        ->panelLayout('grid')
                        ->maxFiles(8)
                        ->disk(Product::imageDisk())
                        ->directory('productos')
                        ->maxSize(4096)
                        ->columnSpanFull(),
                    ColorPicker::make('color')
                        ->label('Color del frasco (si no hay foto)')
                        ->helperText('La tienda dibuja un frasco de este color mientras no subas una foto.')
                        ->default('#1b1712'),
                ]),

            Section::make('Presentaciones, precios y stock')
                ->description('Un perfume suele tener 1 presentación (100 ml). Un decant, varias: 3, 5 y 10 ml.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('variants')
                        ->hiddenLabel()
                        ->relationship()
                        ->defaultItems(1)
                        ->addActionLabel('Agregar tamaño')
                        ->reorderable(false)
                        ->columns(5)
                        ->itemLabel(fn (array $state): ?string => filled($state['size_ml'] ?? null) ? $state['size_ml'].' ml' : null)
                        ->schema([
                            TextInput::make('size_ml')->label('Tamaño')->numeric()->suffix('ml')->minValue(1)->required()->distinct(),
                            TextInput::make('price')->label('Precio')->numeric()->prefix('S/')->minValue(0)->required(),
                            TextInput::make('sale_price')->label('Precio de oferta')->numeric()->prefix('S/')->minValue(0)
                                ->helperText('Vacío = sin oferta')
                                ->nullable()
                                ->lt('price'),
                            // Solo para el reporte de ventas (ganancia). El cliente nunca lo ve.
                            TextInput::make('cost')->label('Tu costo')->numeric()->prefix('S/')->minValue(0)->nullable()
                                ->helperText('Opcional, privado. En decants: lo que te cuesta ese tamaño (perfume + atomizador).'),
                            // Al editar, el stock es solo lectura y no se envía al guardar: así no pisa
                            // las ventas que ocurran mientras el formulario está abierto.
                            // Para cambiarlo usa Inventario → Stock (Reponer / Ajustar).
                            TextInput::make('stock')->label('Stock (unidades)')->numeric()->integer()->minValue(0)->default(0)->required()
                                ->disabled(fn (string $operation) => $operation === 'edit')
                                ->dehydrated(fn (string $operation) => $operation !== 'edit')
                                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Cámbialo en Inventario → Stock' : null),
                        ]),
                ]),

            Section::make('Visibilidad')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Toggle::make('is_active')->label('Visible en la tienda')->default(true),
                    Toggle::make('is_featured')->label('Destacado')
                        ->helperText('Aparece en el inicio mientras aún haya pocas ventas.'),
                    // Ya no se marca a mano: lo calcula App\Services\BestSellers con las ventas pagadas
                    Toggle::make('is_best_seller')->label('Más vendido (automático)')
                        ->disabled()->dehydrated(false)
                        ->helperText(fn (?Product $record) => 'Se marca solo según las ventas pagadas de los últimos '.BestSellers::DAYS.' días. Vendidos: '.($record?->units_sold ?? 0).'.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $low = config('tienda.stock_bajo', 5);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['variants', 'category'])->withSum('variants as stock_total', 'stock'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('image')->label('')->disk(Product::imageDisk())->square()
                    ->defaultImageUrl(fn (Product $r) => 'data:image/svg+xml;utf8,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" rx="6" fill="#f5f0e8"/><rect x="14" y="15" width="20" height="26" rx="5" fill="'.$r->color.'"/><rect x="20" y="7" width="8" height="8" rx="2" fill="#c9a25e"/></svg>')),
                TextColumn::make('name')->label('Producto')
                    ->description(fn (Product $r) => $r->brand)
                    ->searchable(['name', 'brand'])
                    ->sortable(),
                TextColumn::make('category.name')->label('Sección')->badge()
                    ->color(fn (Product $r) => $r->category?->type === 'decant' ? 'info' : 'gray'),
                TextColumn::make('filtro_familia')->label('Familia olfativa')
                    ->state(fn (Product $r) => collect(Families::labels($r->family_groups))->pluck('label')->all() ?: ['Sin familia'])
                    ->badge()
                    ->color(fn ($state) => $state === 'Sin familia' ? 'danger' : 'warning')
                    ->tooltip(fn (Product $r) => $r->family)
                    ->toggleable(),
                TextColumn::make('presentaciones')->label('Tamaños y precio')
                    ->state(fn (Product $r) => $r->variants->map(fn ($v) => $v->size_ml.' ml · S/ '.number_format($v->finalPrice(), 2).($v->sale_price ? ' (oferta)' : ''))->all())
                    ->listWithLineBreaks(),
                TextColumn::make('stock_total')->label('Stock')
                    ->numeric()->sortable()->badge()
                    ->color(fn ($state) => $state <= 0 ? 'danger' : ($state <= $low ? 'warning' : 'success')),
                ToggleColumn::make('is_active')->label('Visible'),
                TextColumn::make('units_sold')->label('Vendidos (90 días)')->numeric()->sortable()
                    ->icon(fn (Product $r) => $r->is_best_seller ? Heroicon::Fire : null)->iconColor('warning')
                    ->tooltip(fn (Product $r) => $r->is_best_seller ? 'Más vendido' : null)
                    ->toggleable(),
                TextColumn::make('updated_at')->label('Actualizado')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->label('Sección')->relationship('category', 'name'),
                SelectFilter::make('gender')->label('Género')->options(['hombre' => 'Hombre', 'mujer' => 'Mujer', 'unisex' => 'Unisex']),
                TernaryFilter::make('is_active')->label('Visible en tienda'),
                Filter::make('en_oferta')->label('En oferta')->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('variants', fn ($v) => $v->whereNotNull('sale_price'))),
                Filter::make('stock_bajo')->label('Con stock bajo o agotado')->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('variants', fn ($v) => $v->where('stock', '<=', $low))),
                Filter::make('sin_foto')->label('Sin foto')->toggle()
                    ->query(fn (Builder $query) => $query->whereNull('image')),
            ])
            ->recordActions([
                EditAction::make(),
                static::makeDecantAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    /** Desde un perfume, crea su versión en decant con un clic */
    public static function makeDecantAction(): Action
    {
        return Action::make('crearDecant')
            ->label('Crear decant')
            ->icon(Heroicon::OutlinedBeaker)
            ->color('gray')
            ->visible(fn (Product $r) => $r->category?->type === 'perfume'
                && ! Product::where('brand', $r->brand)->where('name', $r->name)->where('id', '!=', $r->id)->exists())
            ->modalHeading(fn (Product $r) => "Crear decant de {$r->brand} {$r->name}")
            ->modalDescription('Se copia la foto, notas y descripción. Ajusta precios y stock de cada tamaño.')
            ->schema([
                Grid::make(3)->schema([
                    TextInput::make('p3')->label('Precio 3 ml')->numeric()->prefix('S/')->required(),
                    TextInput::make('p5')->label('Precio 5 ml')->numeric()->prefix('S/')->required(),
                    TextInput::make('p10')->label('Precio 10 ml')->numeric()->prefix('S/')->required(),
                    TextInput::make('s3')->label('Stock 3 ml')->numeric()->integer()->default(0),
                    TextInput::make('s5')->label('Stock 5 ml')->numeric()->integer()->default(0),
                    TextInput::make('s10')->label('Stock 10 ml')->numeric()->integer()->default(0),
                ]),
            ])
            ->action(function (Product $record, array $data) {
                $target = Category::where('type', 'decant')->where('origin', $record->category->origin)->first();
                if (! $target) {
                    Notification::make()->title('No existe una sección de decants para este origen.')->danger()->send();

                    return;
                }
                $decant = $record->replicate(['slug', 'is_best_seller', 'is_featured', 'units_sold']);
                $decant->category_id = $target->id;
                $decant->slug = null;
                $decant->description = "Decant de {$record->name} de {$record->brand}, extraído del frasco original y envasado en atomizador de vidrio sellado.";
                $decant->save();
                foreach ([3, 5, 10] as $ml) {
                    $decant->variants()->create(['size_ml' => $ml, 'price' => $data["p$ml"], 'stock' => (int) ($data["s$ml"] ?? 0)]);
                }
                Notification::make()->title('Decant creado en '.$target->name)->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
