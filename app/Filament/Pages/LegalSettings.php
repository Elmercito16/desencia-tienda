<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Negocio;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Datos del proveedor (Libro de Reclamaciones, pie de página) y textos de Privacidad y Términos */
class LegalSettings extends Page
{
    protected static ?string $slug = 'datos-legales';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Datos legales';

    protected static ?string $title = 'Datos legales y políticas';

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            ...Negocio::datos(),
            'privacidad' => Setting::get('legal_privacidad') ?: Negocio::plantilla('privacidad'),
            'terminos' => Setting::get('legal_terminos') ?: Negocio::plantilla('terminos'),
        ]);
    }

    public function getSubheading(): ?string
    {
        $faltan = Negocio::faltantes();

        return $faltan
            ? 'Completa: '.implode(', ', $faltan).'. Estos datos identifican a tu negocio en el Libro de Reclamaciones y en el pie de página.'
            : 'Estos datos aparecen en el Libro de Reclamaciones, en el pie de página y en las páginas legales.';
    }

    public function form(Schema $schema): Schema
    {
        $placeholders = 'Puedes escribir {razon_social}, {ruc}, {direccion}, {correo}, {whatsapp}, {envio} y {envio_gratis}: la página los cambia por tus datos actuales.';

        return $schema->statePath('data')->components([
            Section::make('Datos del negocio')
                ->description('Tal como figuran en SUNAT.')
                ->columns(2)
                ->schema([
                    TextInput::make('razon_social')->label('Nombre o razón social')->maxLength(150)
                        ->placeholder('Ej.: Elmer Trujillo Pineda'),
                    TextInput::make('ruc')->label('RUC')->maxLength(11)
                        ->regex('/^(10|15|17|20)\d{9}$/')
                        ->validationMessages(['regex' => 'El RUC tiene 11 dígitos y empieza con 10, 15, 17 o 20.']),
                    TextInput::make('direccion')->label('Dirección (domicilio fiscal)')->maxLength(200)->columnSpanFull(),
                    TextInput::make('correo')->label('Correo para reclamos')->email()->maxLength(160)
                        ->helperText('Aquí te llega una copia de cada reclamo. Las respuestas al cliente salen con este correo como "responder a".'),
                ]),
            Section::make('Política de privacidad')
                ->description($placeholders)
                ->collapsible()->collapsed()
                ->schema([RichEditor::make('privacidad')->hiddenLabel()->required()]),
            Section::make('Términos y condiciones')
                ->description($placeholders.' Revisa sobre todo los plazos de pago y la política de cambios y devoluciones.')
                ->collapsible()->collapsed()
                ->schema([RichEditor::make('terminos')->hiddenLabel()->required()]),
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
                        Action::make('ver')->label('Ver Libro de Reclamaciones')->color('gray')
                            ->url(route('complaints.create'))->openUrlInNewTab(),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::put('negocio', collect(['razon_social', 'ruc', 'direccion', 'correo'])
            ->mapWithKeys(fn ($k) => [$k => filled($data[$k] ?? null) ? trim($data[$k]) : null])->all());

        // Si el texto es igual a la plantilla, no se guarda: así recibe las mejoras futuras de la plantilla
        foreach (array_keys(Negocio::PAGES) as $page) {
            $html = (string) ($data[$page] ?? '');
            Setting::put("legal_$page", trim($html) === trim(Negocio::plantilla($page)) ? null : $html);
        }

        Notification::make()->title('Datos legales guardados')->success()->send();
    }
}
