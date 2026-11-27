<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Services\ComboLibre;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/** Ajustes del combo libre de decants: mínimo, máximo y descuento según la cantidad */
class ComboLibreSettings extends Page
{
    protected static ?string $slug = 'combo-libre';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Combo libre';

    protected static ?string $title = 'Combo libre de decants';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(ComboLibre::settings());
    }

    public function getSubheading(): ?string
    {
        return 'El cliente elige sus decants (árabes o de diseñador, de 3, 5 o 10 ml) en /arma-tu-combo/libre. '
            .'Cada decant usa el precio registrado en el panel y se le aplica el descuento según cuántos lleve.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Disponibilidad')->columns(3)->schema([
                Toggle::make('activo')->label('Mostrar el combo libre en la tienda')->columnSpanFull(),
                TextInput::make('minimo')->label('Mínimo de decants')->numeric()->integer()->minValue(1)->maxValue(20)->required(),
                TextInput::make('maximo')->label('Máximo de decants')->numeric()->integer()->minValue(1)->maxValue(20)->required()
                    ->gte('minimo'),
            ]),
            Section::make('Imagen de la tarjeta')
                ->description('Se muestra en la tarjeta "Crea tu combo libre" de /arma-tu-combo. Si no subes ninguna, se dibujan unos frasquitos dorados.')
                ->schema([
                    FileUpload::make('imagen')
                        ->hiddenLabel()
                        ->helperText('PNG o WEBP (fondo transparente queda mejor), unos 800 × 600 px, máximo 5 MB.')
                        ->image()
                        ->imageEditor()
                        ->disk(Product::imageDisk())
                        ->directory('combos')
                        ->maxSize(5120),
                ]),
            Section::make('Descuentos por cantidad')
                ->description('Se aplica el escalón más alto que alcance el cliente. Si un decant ya está en oferta, se cobra el precio más bajo (los descuentos no se suman).')
                ->schema([
                    Repeater::make('descuentos')->hiddenLabel()
                        ->columns(2)
                        ->addActionLabel('Agregar escalón')
                        ->reorderable(false)
                        ->itemLabel(fn (array $state) => filled($state['desde'] ?? null) && filled($state['porcentaje'] ?? null)
                            ? "Desde {$state['desde']} decants: −{$state['porcentaje']} %" : null)
                        ->schema([
                            TextInput::make('desde')->label('Desde (cantidad de decants)')->numeric()->integer()->minValue(1)->maxValue(20)->required()->distinct(),
                            TextInput::make('porcentaje')->label('Descuento')->numeric()->minValue(0)->maxValue(90)->suffix('%')->required(),
                        ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Guardar')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $previous = ComboLibre::settings()['imagen'];
        $imagen = filled($data['imagen'] ?? null) ? (string) $data['imagen'] : null;

        Setting::put('combo_libre', [
            'imagen' => $imagen,
            'activo' => (bool) $data['activo'],
            'minimo' => (int) $data['minimo'],
            'maximo' => (int) $data['maximo'],
            'descuentos' => collect($data['descuentos'] ?? [])
                ->map(fn ($t) => ['desde' => (int) $t['desde'], 'porcentaje' => (float) $t['porcentaje']])
                ->sortBy('desde')->values()->all(),
        ]);

        // Si cambió o se quitó la foto, borra el archivo anterior para no acumular imágenes
        if ($previous && $previous !== $imagen) {
            Storage::disk(Product::imageDisk())->delete($previous);
        }

        $this->form->fill(ComboLibre::settings());
        Notification::make()->title('Combo libre guardado')->success()->send();
    }
}
