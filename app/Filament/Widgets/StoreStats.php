<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\SalesReportPage;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Ventas = pedidos pagados (igual que el Reporte de ventas), en hora de Perú
        $paid = fn () => Order::whereIn('status', SalesReport::PAID);
        $todayStart = CarbonImmutable::now(SalesReport::TZ)->startOfDay();
        $monthStart = $todayStart->startOfMonth();
        $today = $paid()->where('created_at', '>=', $todayStart->utc());
        $month = $paid()->where('created_at', '>=', $monthStart->utc());
        $money = fn ($n) => 'S/ '.number_format((float) $n, 2);

        // Ventas de los últimos 7 días para el minigráfico (una sola consulta)
        $week = $paid()->where('created_at', '>=', $todayStart->subDays(6)->utc())->get(['created_at', 'total'])
            ->groupBy(fn ($o) => CarbonImmutable::parse($o->created_at)->setTimezone(SalesReport::TZ)->format('Y-m-d'));
        $chart = collect(range(6, 0))->map(fn ($d) => (float) ($week->get($todayStart->subDays($d)->format('Y-m-d'))?->sum('total') ?? 0))->all();

        $pending = Order::where('status', 'pendiente')->count();
        $toShip = Order::whereIn('status', ['pagado', 'preparando'])->count();
        $low = ProductVariant::lowStock()->where('stock', '>', 0)->count();
        $out = ProductVariant::where('stock', '<=', 0)->count();
        $monthCount = (clone $month)->count();

        return [
            Stat::make('Ventas de hoy', $money((clone $today)->sum('total')))
                ->description((clone $today)->count().' pedidos pagados')
                ->chart($chart)->color('success'),
            Stat::make('Ventas del mes', $money((clone $month)->sum('total')))
                ->description($monthCount.' pedidos · ticket promedio '.$money($monthCount ? (clone $month)->avg('total') : 0).' · ver reporte →')
                ->url(SalesReportPage::getUrl()),
            Stat::make('Pedidos por atender', $pending + $toShip)
                ->description("$pending por cobrar · $toShip por enviar")
                ->color($pending + $toShip ? 'warning' : 'gray'),
            Stat::make('Alertas de stock', $low + $out)
                ->description("$low con stock bajo · $out agotados")
                ->color($out ? 'danger' : ($low ? 'warning' : 'success')),
        ];
    }
}
