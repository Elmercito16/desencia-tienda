<?php

namespace App\Filament\Resources\CustomerPhotoResource\Pages;

use App\Filament\Resources\CustomerPhotoResource;
use App\Models\CustomerPhoto;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCustomerPhotos extends ManageRecords
{
    protected static string $resource = CustomerPhotoResource::class;

    public function getSubheading(): ?string
    {
        $s = CustomerPhoto::section();
        $visible = CustomerPhoto::where('is_active', true)->count();

        return ! $s['activo']
            ? 'La sección está oculta en la tienda. Actívala con "Texto de la sección".'
            : "Se muestran en el inicio de la tienda bajo el título «{$s['titulo']}». Fotos visibles: $visible. Arrastra para cambiar el orden.";
    }

    protected function getHeaderActions(): array
    {
        return [
            // Varias fotos de una vez
            Action::make('subir')
                ->label('Subir fotos')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Subir fotos de clientes')
                ->modalDescription('Puedes elegir varias a la vez (hasta 30). Se agregan al final de la galería, visibles en la tienda.')
                ->modalSubmitActionLabel('Agregar a la galería')
                ->schema([
                    CustomerPhotoResource::photoUpload('fotos', multiple: true)->label('Fotos'),
                ])
                ->action(function (array $data) {
                    $order = (int) CustomerPhoto::max('sort_order');
                    foreach ((array) $data['fotos'] as $path) {
                        CustomerPhoto::create(['image' => $path, 'sort_order' => ++$order, 'is_active' => true]);
                    }
                    $n = count((array) $data['fotos']);
                    Notification::make()->title($n === 1 ? 'Se agregó 1 foto' : "Se agregaron $n fotos")->success()->send();
                }),

            // Título y texto general de la sección
            Action::make('texto')
                ->label('Texto de la sección')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->modalHeading('Texto de la sección "Nuestros clientes"')
                ->fillForm(fn () => CustomerPhoto::section())
                ->schema([
                    Toggle::make('activo')->label('Mostrar la sección en el inicio'),
                    TextInput::make('etiqueta')->label('Texto pequeño de arriba')->required()->maxLength(40),
                    TextInput::make('titulo')->label('Título')->required()->maxLength(80),
                    Textarea::make('texto')->label('Descripción (para todas las fotos)')->rows(3)->maxLength(300),
                ])
                ->action(function (array $data) {
                    Setting::put('clientes', [
                        'activo' => (bool) $data['activo'],
                        'etiqueta' => trim($data['etiqueta']),
                        'titulo' => trim($data['titulo']),
                        'texto' => trim((string) ($data['texto'] ?? '')),
                    ]);
                    Notification::make()->title('Texto guardado')->success()->send();
                }),

            Action::make('ver')->label('Ver en la tienda')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')->url(route('home').'#nuestros-clientes')->openUrlInNewTab(),
        ];
    }
}
