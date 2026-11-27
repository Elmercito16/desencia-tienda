<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerPhotoResource\Pages;
use App\Models\CustomerPhoto;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use UnitEnum;

/** Galería "Nuestros clientes" del inicio de la tienda */
class CustomerPhotoResource extends Resource
{
    protected static ?string $model = CustomerPhoto::class;

    protected static ?string $slug = 'nuestros-clientes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Nuestros clientes';

    protected static ?string $modelLabel = 'foto de cliente';

    protected static ?string $pluralModelLabel = 'nuestros clientes';

    protected static ?int $navigationSort = 3;

    /**
     * Subida de fotos: se reducen en el navegador a 1400 px como máximo (las fotos del celular
     * pesan varios MB) para que la tienda cargue rápido.
     */
    public static function photoUpload(string $name, bool $multiple = false): FileUpload
    {
        $upload = FileUpload::make($name)
            ->image()
            ->imageEditor()
            ->imageResizeMode('contain')
            ->imageResizeTargetWidth('1400')
            ->imageResizeTargetHeight('1400')
            ->imageResizeUpscale(false)
            ->disk(Product::imageDisk())
            ->directory('clientes')
            ->maxSize(10240)
            ->required();

        return $multiple
            ? $upload->multiple()->reorderable()->maxFiles(30)->panelLayout('grid')
            : $upload;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            static::photoUpload('image')->label('Foto')->columnSpanFull(),
            TextInput::make('caption')->label('Texto bajo la foto (opcional)')
                ->placeholder('María · Arequipa')->maxLength(80)
                ->helperText('Por ejemplo, el nombre y la ciudad del cliente, o lo que compró. Pide permiso al cliente antes de publicar su foto.'),
            Toggle::make('is_active')->label('Visible en la tienda')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Foto')->disk(Product::imageDisk())
                    ->imageHeight(110)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:.6rem;width:150px;height:110px']),
                TextColumn::make('caption')->label('Texto')->placeholder('Sin texto')->color('gray'),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->recordActions([
                EditAction::make()->label('Editar')->modalHeading('Editar foto'),
                DeleteAction::make()->label('Borrar'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('ocultar')->label('Ocultar')->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('mostrar')->label('Mostrar')->icon(Heroicon::OutlinedEye)
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('Aún no hay fotos de clientes')
            ->emptyStateDescription('Usa "Subir fotos" para agregar varias a la vez. Mientras no haya ninguna visible, la sección no aparece en el inicio.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCustomerPhotos::route('/'),
        ];
    }
}
