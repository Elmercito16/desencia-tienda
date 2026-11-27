<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Services\PaymentInfo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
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

/** Datos para pagar que ve el cliente al terminar su pedido: Yape (con QR) y transferencia */
class PaymentSettings extends Page
{
    protected static ?string $slug = 'datos-de-pago';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Datos de pago';

    protected static ?string $title = 'Datos de pago';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(PaymentInfo::settings());
    }

    public function getSubheading(): ?string
    {
        return 'Lo que ve el cliente en la página de su pedido para pagar, con botones para copiar cada dato.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Yape')
                ->icon(Heroicon::OutlinedDevicePhoneMobile)
                ->columns(2)
                ->schema([
                    FileUpload::make('yape.qr')
                        ->label('Código QR de Yape')
                        ->helperText('En la app de Yape: toca tu QR (arriba) → Compartir o Descargar, y súbelo aquí. Recórtalo para que solo se vea el código.')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatioOptions(['1:1'])
                        ->disk(Product::imageDisk())
                        ->directory('pagos')
                        ->maxSize(4096)
                        ->columnSpanFull(),
                    TextInput::make('yape.numero')->label('Número de Yape')->tel()->required()
                        ->regex('/^\s*9[\d\s]{8,11}$/')
                        ->validationMessages(['regex' => 'Escribe un celular de 9 dígitos que empiece con 9.']),
                    TextInput::make('yape.titular')->label('A nombre de')->required()->maxLength(80),
                ]),

            Section::make('Transferencia bancaria')
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->columns(2)
                ->schema([
                    TextInput::make('transferencia.banco')->label('Banco')->required()->maxLength(40),
                    TextInput::make('transferencia.titular')->label('A nombre de')->required()->maxLength(80),
                    TextInput::make('transferencia.cuenta')->label('Número de cuenta')->required()->maxLength(30)
                        ->helperText('Puedes escribirlo con guiones; al copiarlo el cliente se lleva solo los números.'),
                    TextInput::make('transferencia.cci')->label('CCI (para otros bancos)')->required()
                        ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                            if (strlen(PaymentInfo::digits($value)) !== 20) {
                                $fail('El CCI tiene 20 dígitos.');
                            }
                        }),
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
        $previousQr = PaymentInfo::settings()['yape']['qr'];
        $qr = $data['yape']['qr'] ?? null;

        Setting::put('pagos', [
            'yape' => [
                'numero' => PaymentInfo::digits($data['yape']['numero']),
                'titular' => trim($data['yape']['titular']),
                'qr' => $qr,
            ],
            'transferencia' => [
                'banco' => trim($data['transferencia']['banco']),
                'titular' => trim($data['transferencia']['titular']),
                'cuenta' => trim($data['transferencia']['cuenta']),
                'cci' => trim($data['transferencia']['cci']),
            ],
        ]);

        // Si se cambió o quitó el QR, se borra la imagen anterior
        if ($previousQr && $previousQr !== $qr) {
            Storage::disk(Product::imageDisk())->delete($previousQr);
        }

        Notification::make()->title('Datos de pago guardados')->success()->send();
    }
}
