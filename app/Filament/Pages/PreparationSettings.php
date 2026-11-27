<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Services\PreparationVideo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/** Sección "Así preparamos tu pedido" del inicio: video (de TikTok o subido a la tienda) y textos */
class PreparationSettings extends Page
{
    protected static ?string $slug = 'video-de-preparacion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Video de preparación';

    protected static ?string $title = 'Así preparamos tu pedido';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(PreparationVideo::settings());
    }

    public function getSubheading(): ?string
    {
        return 'Sección del inicio de la tienda con tu video a un lado y el texto al otro. Cambia el video o el texto cuando quieras.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Grid::make(['default' => 1, 'lg' => 5])->schema([
                Section::make('Video')
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        ToggleButtons::make('fuente')->label('¿De dónde sale el video?')
                            ->options(['tiktok' => 'De TikTok', 'archivo' => 'Subido a la tienda'])
                            ->icons(['tiktok' => Heroicon::OutlinedLink, 'archivo' => Heroicon::OutlinedArrowUpTray])
                            ->inline()->required()->live()
                            ->helperText(fn (Get $get) => $get('fuente') === 'archivo'
                                ? 'Recomendado: se ve siempre, aunque el cliente tenga un bloqueador de anuncios, y carga más rápido.'
                                : 'Ojo: los clientes con bloqueador de anuncios (o "prevención de seguimiento estricta") pueden ver "Unable to load player". Para evitarlo, sube el video a la tienda.'),

                        FileUpload::make('video')
                            ->label('Video')
                            ->helperText('MP4 vertical, de hasta 40 MB (un video de 1 minuto descargado de TikTok pesa unos 5 a 15 MB). En TikTok: tu video → Compartir → Guardar video.')
                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                            ->disk(Product::imageDisk())
                            ->directory('videos')
                            ->maxSize(40960)
                            ->visible(fn (Get $get) => $get('fuente') === 'archivo'),

                        TextInput::make('tiktok_url')
                            ->label(fn (Get $get) => $get('fuente') === 'archivo' ? 'Enlace de tu TikTok (opcional)' : 'Enlace del video de TikTok')
                            ->placeholder('https://www.tiktok.com/@desencia22/video/…')
                            ->helperText(fn (Get $get) => $get('fuente') === 'archivo'
                                ? 'Se usa para el enlace "Ver más videos en TikTok".'
                                : 'En TikTok abre tu video → Compartir → Copiar enlace, y pégalo aquí. El video debe ser público.')
                            ->url()->maxLength(300)
                            ->required(fn (Get $get) => $get('fuente') !== 'archivo')
                            ->live(onBlur: true),

                        // Vista previa del reproductor de TikTok
                        Html::make(function (Get $get) {
                            $url = (string) $get('tiktok_url');
                            $id = PreparationVideo::videoId($url);
                            if ($id) {
                                return new HtmlString('<div style="max-width:280px;margin:auto;aspect-ratio:9/16;border-radius:14px;overflow:hidden;background:#000">'
                                    .'<iframe src="'.e(PreparationVideo::playerUrl($id)).'" style="width:100%;height:100%;border:0" allow="fullscreen; encrypted-media; picture-in-picture" loading="lazy" title="Vista previa"></iframe></div>');
                            }
                            $msg = PreparationVideo::isShortLink($url)
                                ? 'Es un enlace corto de la app: al guardar se buscará el video completo.'
                                : 'Pega el enlace de un video de TikTok para ver la vista previa.';

                            return new HtmlString('<p style="font-size:.85rem;color:#6b7280">'.e($msg).'</p>');
                        })->visible(fn (Get $get) => $get('fuente') !== 'archivo'),
                    ]),

                Section::make('Texto')
                    ->columnSpan(['lg' => 3])
                    ->schema([
                        Toggle::make('activo')->label('Mostrar la sección en el inicio'),
                        TextInput::make('etiqueta')->label('Texto pequeño de arriba')->placeholder('Transparencia')->required()->maxLength(40),
                        TextInput::make('titulo')->label('Título')->required()->maxLength(90),
                        Textarea::make('texto')->label('Descripción')
                            ->helperText('Deja una línea en blanco entre párrafos.')
                            ->rows(10)->maxLength(1500),
                        Toggle::make('pasos')->label('Mostrar debajo los 4 pasos (frasco original, decantado, sellado y empaque)'),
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
                        Action::make('ver')->label('Ver en la tienda')->color('gray')
                            ->url(route('home').'#preparacion')->openUrlInNewTab(),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $previous = PreparationVideo::settings();
        $fuente = $data['fuente'] === 'archivo' ? 'archivo' : 'tiktok';
        $video = $data['video'] ?? null;
        $url = trim((string) ($data['tiktok_url'] ?? ''));

        if ($fuente === 'archivo' && blank($video)) {
            throw ValidationException::withMessages(['data.video' => 'Sube el video, o elige "De TikTok".']);
        }

        if ($url !== '') {
            // Enlace corto de la app → se busca el enlace completo del video
            if (! PreparationVideo::videoId($url) && PreparationVideo::isShortLink($url)) {
                $url = PreparationVideo::resolveShortLink($url) ?? $url;
            }
            if (! PreparationVideo::videoId($url)) {
                throw ValidationException::withMessages([
                    'data.tiktok_url' => 'No encontramos el video en ese enlace. Usa el enlace de un video de TikTok, por ejemplo https://www.tiktok.com/@desencia22/video/7697679780564552980',
                ]);
            }
            // Se guarda sin "?is_from_webapp=…" y demás parámetros de seguimiento
            $url = strtok($url, '?');
        }

        Setting::put('preparacion', [
            'activo' => (bool) $data['activo'],
            'fuente' => $fuente,
            'video' => $video,
            'tiktok_url' => $url,
            'etiqueta' => trim($data['etiqueta']),
            'titulo' => trim($data['titulo']),
            'texto' => trim((string) ($data['texto'] ?? '')),
            'pasos' => (bool) $data['pasos'],
        ]);

        // Si se cambió o quitó el video subido, se borra el archivo anterior
        if (filled($previous['video']) && $previous['video'] !== $video) {
            Storage::disk(Product::imageDisk())->delete($previous['video']);
        }

        $this->data['tiktok_url'] = $url;
        Notification::make()->title('Sección guardada')->success()->send();
    }
}
