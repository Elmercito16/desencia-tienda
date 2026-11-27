<?php

namespace App\Filament\Pages;

use App\Services\QuizStats;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Estadísticas del test "Encuentra tu perfume ideal" */
class QuizStatsPage extends Page
{
    protected static ?string $slug = 'estadisticas-del-test';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Estadísticas del test';

    protected static ?string $title = 'Estadísticas del test de perfumes';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.quiz-stats';

    /** Período en días (0 = desde el inicio), se guarda en la URL */
    #[Url]
    public int $days = 30;

    public function getSubheading(): ?string
    {
        return 'Qué buscan los clientes en el test "Encuentra tu perfume ideal", qué se les recomienda y cuántos terminan comprando. No se guardan datos personales.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ver')->label('Ver el test')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(route('quiz'))->openUrlInNewTab(),
        ];
    }

    protected function getViewData(): array
    {
        $days = array_key_exists($this->days, QuizStats::PERIODS) ? $this->days : 30;

        return ['s' => QuizStats::build($days), 'periods' => QuizStats::PERIODS];
    }
}
