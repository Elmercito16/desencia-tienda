<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Preguntas frecuentes de /preguntas-frecuentes */
class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $slug = 'preguntas-frecuentes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio web';

    protected static ?string $navigationLabel = 'Preguntas frecuentes';

    protected static ?string $modelLabel = 'pregunta';

    protected static ?string $pluralModelLabel = 'preguntas frecuentes';

    protected static ?string $recordTitleAttribute = 'question';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('question')->label('Pregunta')->placeholder('¿Qué es un decant?')
                        ->required()->maxLength(200)->columnSpanFull(),
                    Textarea::make('answer')->label('Respuesta')->rows(7)->required()->maxLength(3000)->columnSpanFull()
                        ->helperText('Los saltos de línea se respetan. Puedes escribir {envio}, {envio_gratis} o {whatsapp} y la página pondrá el costo de envío, el monto para envío gratis y tu número actuales.'),
                    Select::make('group')->label('Tema')->options(Faq::GROUPS)->default('decants')->required()->native(false),
                    TextInput::make('sort_order')->label('Orden')->numeric()->integer()->default(0)
                        ->helperText('También puedes arrastrarlas en la lista'),
                    Toggle::make('is_active')->label('Visible en la página')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('question')->label('Pregunta')->searchable()->wrap()
                    ->description(fn (Faq $r) => str($r->answer)->limit(90)),
                TextColumn::make('group')->label('Tema')->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => Faq::GROUPS[$state] ?? $state),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->filters([SelectFilter::make('group')->label('Tema')->options(Faq::GROUPS)])
            ->emptyStateHeading('Aún no hay preguntas')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
        ];
    }
}
