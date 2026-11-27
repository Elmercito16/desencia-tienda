<?php

namespace App\Services;

use App\Models\Product;
use App\Models\QuizResponse;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Estadísticas del test "Encuentra tu perfume ideal" para el panel:
 * qué buscan los clientes, qué se les recomienda y cuántos terminan comprando o escribiendo.
 */
class QuizStats
{
    public const PERIODS = [7 => 'Últimos 7 días', 30 => 'Últimos 30 días', 90 => 'Últimos 90 días', 0 => 'Desde el inicio'];

    /** Un aroma muy pedido (≥ este % de los tests) con menos de MIN_OPTIONS perfumes con stock = "te faltan opciones" */
    public const HIGH_DEMAND = 25;

    public const MIN_OPTIONS = 4;

    public static function build(int $days): array
    {
        $tz = SalesReport::TZ;
        $query = QuizResponse::query();
        if ($days > 0) {
            $query->where('created_at', '>=', CarbonImmutable::now($tz)->subDays($days - 1)->startOfDay()->utc());
        }
        $rows = $query->orderByDesc('created_at')->get();
        $total = $rows->count();
        $pct = fn (int $n) => $total ? round($n * 100 / $total) : 0;
        $questions = PerfumeQuiz::questions();

        // Respuestas de cada pregunta (los aromas pueden ser 2 por test)
        $answers = [];
        foreach ($questions as $key => $q) {
            $counts = [];
            foreach ($rows as $r) {
                foreach ((array) ($key === 'aromas' ? $r->aromas : [$r->{$key}]) as $value) {
                    $counts[$value] = ($counts[$value] ?? 0) + 1;
                }
            }
            $answers[$key] = [
                'title' => $q['titulo'],
                'options' => collect($q['opciones'])->map(fn ($o, $value) => [
                    'label' => $o[0],
                    'count' => $counts[$value] ?? 0,
                    'pct' => $pct($counts[$value] ?? 0),
                ])->sortByDesc('count')->values()->all(),
            ];
        }

        return [
            'days' => $days,
            'total' => $total,
            'added' => ['count' => $rows->where('clicked_add', true)->count(), 'pct' => $pct($rows->where('clicked_add', true)->count())],
            'combo' => ['count' => $rows->where('clicked_combo', true)->count(), 'pct' => $pct($rows->where('clicked_combo', true)->count())],
            'whatsapp' => ['count' => $rows->where('clicked_whatsapp', true)->count(), 'pct' => $pct($rows->where('clicked_whatsapp', true)->count())],
            'any' => $pct($rows->filter(fn ($r) => $r->clicked_add || $r->clicked_combo || $r->clicked_whatsapp)->count()),
            'answers' => $answers,
            'demand' => static::demand($answers['aromas']['options'], $total),
            'products' => static::topProducts($rows),
            'daily' => static::daily($rows, $days ?: 30, $tz),
            'recent' => $rows->take(12)->map(fn (QuizResponse $r) => [
                'date' => CarbonImmutable::parse($r->created_at)->setTimezone($tz)->locale('es')->translatedFormat('d M · H:i'),
                'summary' => PerfumeQuiz::summary($r->only(['para', 'momento', 'aromas', 'intensidad', 'formato'])),
                'first' => $r->recommended[0] ?? null,
                'add' => $r->clicked_add, 'combo' => $r->clicked_combo, 'whatsapp' => $r->clicked_whatsapp,
            ])->values(),
            'names' => Product::whereIn('id', $rows->take(12)->pluck('recommended')->flatten()->unique())->get(['id', 'brand', 'name'])
                ->mapWithKeys(fn ($p) => [$p->id => $p->brand.' '.$p->name]),
        ];
    }

    /**
     * Aromas más buscados frente a cuántos perfumes con stock tienes de cada uno.
     * Si un aroma es muy pedido y tienes pocas opciones, conviene comprar más de esa familia.
     */
    private static function demand(array $aromas, int $total): array
    {
        $labels = Families::options();
        $stock = Product::active()->whereHas('variants', fn ($v) => $v->where('stock', '>', 0))->pluck('family_groups');

        return collect(Families::groups())->keys()->map(function ($key) use ($aromas, $labels, $stock) {
            $row = collect($aromas)->firstWhere('label', $labels[$key]) ?? ['count' => 0, 'pct' => 0];
            $available = $stock->filter(fn ($g) => in_array($key, (array) $g, true))->count();

            return [
                'label' => $labels[$key],
                'pct' => $row['pct'],
                'count' => $row['count'],
                'available' => $available,
                'short' => $row['pct'] >= static::HIGH_DEMAND && $available < static::MIN_OPTIONS,
            ];
        })->sortByDesc('pct')->values()->all();
    }

    /** Perfumes que más se recomiendan (y cuántas veces salieron en primer lugar) */
    private static function topProducts(Collection $rows): array
    {
        $times = [];
        $first = [];
        foreach ($rows as $r) {
            foreach ((array) $r->recommended as $i => $id) {
                $times[$id] = ($times[$id] ?? 0) + 1;
                if ($i === 0) {
                    $first[$id] = ($first[$id] ?? 0) + 1;
                }
            }
        }
        arsort($times);
        $ids = array_slice(array_keys($times), 0, 10);
        $products = Product::with('category')->whereIn('id', $ids)->get()->keyBy('id');

        return array_values(array_filter(array_map(fn ($id) => isset($products[$id]) ? [
            'name' => $products[$id]->brand.' '.$products[$id]->name,
            'type' => $products[$id]->category?->type === 'decant' ? 'Decant' : 'Frasco',
            'times' => $times[$id],
            'first' => $first[$id] ?? 0,
        ] : null, $ids)));
    }

    /** Tests por día (hora de Perú) */
    private static function daily(Collection $rows, int $days, string $tz): array
    {
        $byDay = $rows->countBy(fn ($r) => CarbonImmutable::parse($r->created_at)->setTimezone($tz)->format('Y-m-d'));
        $days = min($days, 90);
        $out = [];
        for ($d = $days - 1; $d >= 0; $d--) {
            $date = CarbonImmutable::now($tz)->subDays($d);
            $out[] = ['label' => $date->format('d/m'), 'count' => $byDay[$date->format('Y-m-d')] ?? 0];
        }

        return $out;
    }
}
