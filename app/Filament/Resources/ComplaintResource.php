<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComplaintResource\Pages;
use App\Mail\ComplaintAnswered;
use App\Models\Complaint;
use App\Support\LocalTime;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Libro de Reclamaciones: las hojas llegan desde /libro-de-reclamaciones.
 * No se crean, editan ni borran desde el panel (se conservan); solo se registra la respuesta.
 */
class ComplaintResource extends Resource
{
    protected static ?string $model = Complaint::class;

    protected static ?string $slug = 'reclamaciones';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Atención al cliente';

    protected static ?string $navigationLabel = 'Libro de reclamaciones';

    protected static ?string $modelLabel = 'hoja de reclamación';

    protected static ?string $pluralModelLabel = 'libro de reclamaciones';

    protected static ?string $recordTitleAttribute = 'number';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Cuántas hojas faltan responder (en rojo si alguna ya venció) */
    public static function getNavigationBadge(): ?string
    {
        $n = Complaint::where('status', '!=', 'respondido')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return Complaint::where('status', '!=', 'respondido')->whereDate('due_at', '<=', LocalTime::now()->addDays(3)->toDateString())->exists()
            ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Reclamos y quejas por responder';
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'pendiente' => 'warning',
            'en_proceso' => 'info',
            'respondido' => 'success',
            default => 'gray',
        };
    }

    /** Texto del plazo: "Vence hoy", "Faltan 5 días hábiles", "Vencido hace 2 días hábiles" */
    public static function deadlineLabel(Complaint $c): string
    {
        if ($c->status === 'respondido') {
            return 'Respondido el '.LocalTime::format($c->responded_at, 'd/m/Y');
        }
        $left = $c->businessDaysLeft();

        return match (true) {
            $left > 1 => "Faltan {$left} días hábiles",
            $left === 1 => 'Falta 1 día hábil',
            $left === 0 => 'Vence hoy',
            default => 'Vencido hace '.abs($left).' '.(abs($left) === 1 ? 'día hábil' : 'días hábiles'),
        };
    }

    public static function deadlineColor(Complaint $c): string
    {
        if ($c->status === 'respondido') {
            return 'success';
        }
        $left = $c->businessDaysLeft();

        return $left <= 3 ? 'danger' : ($left <= 7 ? 'warning' : 'gray');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Hoja de reclamación')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('number')->label('N.º')->weight(FontWeight::Bold)->copyable(),
                TextEntry::make('type')->label('Tipo')->badge()
                    ->formatStateUsing(fn ($state) => Complaint::TYPES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'reclamo' ? 'danger' : 'warning'),
                TextEntry::make('created_at')->label('Registrada')->dateTime('d/m/Y H:i'),
                // Es una fecha sin hora: se muestra tal cual (sin pasar a hora de Perú, que la correría al día anterior)
                TextEntry::make('due_at')->label('Responder hasta')->date('d/m/Y', 'UTC')
                    ->badge()->color(fn (Complaint $r) => static::deadlineColor($r))
                    ->helperText(fn (Complaint $r) => static::deadlineLabel($r)),
            ]),
            Section::make('1. Consumidor')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('name')->label('Nombre'),
                TextEntry::make('document_number')->label('Documento')
                    ->formatStateUsing(fn (Complaint $r) => (Complaint::DOCUMENT_TYPES[$r->document_type] ?? $r->document_type).' '.$r->document_number),
                TextEntry::make('phone')->label('Teléfono')->copyable(),
                TextEntry::make('email')->label('Correo')->copyable(),
                TextEntry::make('address')->label('Domicilio')->columnSpan(2),
                TextEntry::make('guardian_name')->label('Padre, madre o apoderado (menor de edad)')
                    ->visible(fn (Complaint $r) => $r->is_minor),
            ]),
            Section::make('2. Bien contratado')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('item_type')->label('Tipo')->formatStateUsing(fn ($state) => Complaint::ITEM_TYPES[$state] ?? $state),
                TextEntry::make('order_code')->label('N.º de pedido')->placeholder('—')
                    ->url(fn (Complaint $r) => ($o = \App\Models\Order::where('code', $r->order_code)->first()) ? OrderResource::getUrl('view', ['record' => $o]) : null),
                TextEntry::make('amount')->label('Monto reclamado')->money('PEN')->placeholder('—'),
                TextEntry::make('item_description')->label('Descripción')->columnSpanFull(),
            ]),
            Section::make('3. Detalle')->columnSpanFull()->schema([
                TextEntry::make('detail')->label('Detalle')->extraAttributes(['style' => 'white-space:pre-line']),
                TextEntry::make('request')->label('Pedido del consumidor')->extraAttributes(['style' => 'white-space:pre-line']),
                TextEntry::make('response_channel')->label('Quiere la respuesta por')
                    ->formatStateUsing(fn ($state) => Complaint::CHANNELS[$state] ?? $state),
            ]),
            Section::make('4. Respuesta del proveedor')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => Complaint::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => static::statusColor($state)),
                TextEntry::make('responded_at')->label('Fecha de respuesta')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('copy_sent_at')->label('Copia enviada al consumidor')->dateTime('d/m/Y H:i')
                    ->placeholder('No (revisa la configuración del correo)'),
                TextEntry::make('response')->label('Respuesta')->placeholder('Aún no hay respuesta')
                    ->extraAttributes(['style' => 'white-space:pre-line'])->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('N.º')->weight(FontWeight::Bold)->searchable(),
                TextColumn::make('created_at')->label('Fecha')->date('d/m/Y')->sortable(),
                TextColumn::make('type')->label('Tipo')->badge()
                    ->formatStateUsing(fn ($state) => Complaint::TYPES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'reclamo' ? 'danger' : 'warning'),
                TextColumn::make('name')->label('Consumidor')->searchable()
                    ->description(fn (Complaint $r) => Str::limit($r->item_description, 45)),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => Complaint::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => static::statusColor($state)),
                TextColumn::make('due_at')->label('Plazo')->date('d/m/Y', 'UTC')->sortable()
                    ->badge()->color(fn (Complaint $r) => static::deadlineColor($r))
                    ->description(fn (Complaint $r) => static::deadlineLabel($r)),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(Complaint::STATUSES),
                SelectFilter::make('type')->label('Tipo')->options(Complaint::TYPES),
            ])
            ->emptyStateHeading('Sin reclamos ni quejas')
            ->emptyStateDescription('Las hojas que registren tus clientes en /libro-de-reclamaciones aparecerán aquí.')
            ->recordActions([ViewAction::make(), static::respondAction()]);
    }

    /** Marca la hoja "en proceso" (por ejemplo, mientras coordinas una solución con el cliente) */
    public static function inProcessAction(): Action
    {
        return Action::make('enProceso')
            ->label('Marcar en proceso')
            ->icon(Heroicon::OutlinedClock)
            ->color('info')
            ->visible(fn (Complaint $r) => $r->status === 'pendiente')
            ->action(function (Complaint $record) {
                $record->update(['status' => 'en_proceso']);
                Notification::make()->title("Hoja {$record->number} en proceso")->success()->send();
            });
    }

    /** Registra la respuesta del proveedor y, si el cliente la pidió por correo, se la envía */
    public static function respondAction(): Action
    {
        return Action::make('responder')
            ->label(fn (Complaint $r) => $r->status === 'respondido' ? 'Corregir respuesta' : 'Responder')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('success')
            ->modalHeading(fn (Complaint $r) => "Responder hoja N.º {$r->number}")
            ->modalDescription(fn (Complaint $r) => 'Pedido del consumidor: '.Str::limit($r->request, 220))
            ->fillForm(fn (Complaint $r) => [
                'response' => $r->response,
                'send_email' => $r->response_channel === 'correo',
            ])
            ->schema([
                Textarea::make('response')->label('Respuesta / acciones adoptadas')->rows(7)->required()->maxLength(5000)
                    ->helperText('Explica la solución o las acciones que tomaste. Queda registrada en la hoja y el cliente la ve en su enlace.'),
                Toggle::make('send_email')->label('Enviar la respuesta al correo del cliente')
                    ->helperText(fn (Complaint $r) => $r->response_channel === 'domicilio'
                        ? 'El cliente pidió la respuesta por carta a su domicilio: envíala también por ese medio.'
                        : 'El cliente pidió la respuesta por correo.'),
            ])
            ->action(function (Complaint $record, array $data) {
                $record->update([
                    'response' => $data['response'],
                    'status' => 'respondido',
                    'responded_at' => $record->responded_at ?? now(),
                ]);

                if (! ($data['send_email'] ?? false)) {
                    Notification::make()->title("Respuesta registrada en la hoja {$record->number}")->success()->send();

                    return;
                }

                try {
                    Mail::to($record->email)->send(new ComplaintAnswered($record));
                    $real = ! in_array(config('mail.default'), ['log', 'array'], true);
                    Notification::make()
                        ->title($real ? 'Respuesta registrada y enviada por correo' : 'Respuesta registrada')
                        ->body($real ? null : 'El correo de la tienda aún no está configurado, así que no se envió. Envíasela al cliente por otro medio.')
                        ->{$real ? 'success' : 'warning'}()->send();
                } catch (\Throwable $e) {
                    Log::warning("No se pudo enviar la respuesta del reclamo {$record->number}: ".$e->getMessage());
                    Notification::make()->title('Respuesta registrada, pero no se pudo enviar el correo')
                        ->body('Revisa la configuración del correo o envíasela al cliente por otro medio.')->warning()->send();
                }
            });
    }

    /** Abre WhatsApp con el cliente (para coordinar; la respuesta formal va por correo o carta) */
    public static function whatsappAction(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('gray')
            ->url(function (Complaint $r) {
                $phone = preg_replace('/\D/', '', $r->phone);
                if (strlen($phone) === 9) {
                    $phone = '51'.$phone;
                }
                $first = Str::of($r->name)->trim()->before(' ');
                $tipo = mb_strtolower(Complaint::TYPES[$r->type] ?? 'reclamo');

                return 'https://wa.me/'.$phone.'?text='.rawurlencode("Hola {$first}, te escribimos de ".config('tienda.nombre')." por tu {$tipo} N.º {$r->number}.");
            })
            ->openUrlInNewTab();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplaints::route('/'),
            'view' => Pages\ViewComplaint::route('/{record}'),
        ];
    }
}
