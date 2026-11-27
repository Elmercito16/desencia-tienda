<?php

namespace App\Filament\Pages;

use App\Models\ProductVariant;
use App\Services\SalesReport;
use App\Services\SalesReportExport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Reporte de ventas por mes: totales, ganancia aproximada, gráficos, productos y Excel */
class SalesReportPage extends Page
{
    protected static ?string $slug = 'reporte-de-ventas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Reporte de ventas';

    protected static ?string $title = 'Reporte de ventas';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.sales-report';

    /** Mes elegido, "2026-11" (se guarda en la URL: ?month=2026-11) */
    #[Url]
    public string $month = '';

    private ?array $report = null;

    public function mount(): void
    {
        $months = SalesReport::months();
        if (! isset($months[$this->month])) {
            $this->month = array_key_first($months);
        }
    }

    public function updatedMonth(): void
    {
        $this->report = null;
    }

    public function getReport(): array
    {
        return $this->report ??= SalesReport::build(SalesReport::parseMonth($this->month));
    }

    public function getSubheading(): ?string
    {
        return 'Ventas = pedidos pagados, preparando, enviados o entregados (hora de Perú). Los pendientes de pago y cancelados se muestran aparte.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('excel')
                ->label('Descargar Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(function () {
                    $report = $this->getReport();

                    return SalesReportExport::make($report)->download(SalesReportExport::filename($report));
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'r' => $this->getReport(),
            'months' => SalesReport::months(),
            'withoutCost' => ProductVariant::whereNull('cost')->whereHas('product', fn ($q) => $q->where('is_active', true))->count(),
        ];
    }
}
