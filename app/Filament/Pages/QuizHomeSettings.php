<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Services\PerfumeQuiz;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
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

/** Invitación al test "Encuentra tu perfume ideal" en el inicio: imagen y textos */
class QuizHomeSettings extends Page
{
    protected static ?string $slug = 'test-de-perfumes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Test de perfumes';

    protected static ?string $title = 'Test de perfumes en el inicio';

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(PerfumeQuiz::homeSettings());
    }

    public function getSubheading(): ?string
    {
        return 'La invitación "¿No sabes cuál elegir?" del inicio, que lleva al test "Encuentra tu perfume ideal". Las estadísticas están en Ventas → Estadísticas del test.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Imagen')
                ->description('Se muestra a la derecha de la invitación (arriba en celular). Si no subes ninguna, se dibujan tres frasquitos.')
                ->schema([
                    FileUpload::make('imagen')
                        ->hiddenLabel()
                        ->helperText('PNG o WEBP con fondo transparente queda mejor (por ejemplo tus frascos o decants), unos 800 × 600 px, máximo 5 MB. El fondo de la sección es oscuro.')
                        ->image()
                        ->imageEditor()
                        ->disk(Product::imageDisk())
                        ->directory('test')
                        ->maxSize(5120),
                ]),
            Section::make('Textos')
                ->columns(2)
                ->schema([
                    Toggle::make('activo')->label('Mostrar la invitación en el inicio')->columnSpanFull(),
                    TextInput::make('etiqueta')->label('Texto pequeño de arriba')->required()->maxLength(40),
                    TextInput::make('boton')->label('Texto del botón')->required()->maxLength(30),
                    TextInput::make('titulo')->label('Título')->required()->maxLength(70),
                    TextInput::make('titulo_acento')->label('Segunda línea (cursiva dorada)')->maxLength(70),
                    Textarea::make('texto')->label('Descripción')->rows(2)->maxLength(220)->columnSpanFull(),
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
                        Action::make('inicio')->label('Ver en el inicio')->color('gray')->url(route('home'))->openUrlInNewTab(),
                        Action::make('test')->label('Abrir el test')->color('gray')->url(route('quiz'))->openUrlInNewTab(),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $previous = PerfumeQuiz::homeSettings()['imagen'];
        $image = $data['imagen'] ?? null;

        Setting::put('test_inicio', [
            'activo' => (bool) $data['activo'],
            'etiqueta' => trim($data['etiqueta']),
            'titulo' => trim($data['titulo']),
            'titulo_acento' => trim((string) ($data['titulo_acento'] ?? '')),
            'texto' => trim((string) ($data['texto'] ?? '')),
            'boton' => trim($data['boton']),
            'imagen' => $image,
        ]);

        // Si se cambió o quitó la imagen, se borra la anterior
        if ($previous && $previous !== $image) {
            Storage::disk(Product::imageDisk())->delete($previous);
        }

        Notification::make()->title('Invitación al test guardada')->success()->send();
    }
}
