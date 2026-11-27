<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Test "Encuentra tu perfume ideal": preguntas y recomendación.
 *
 * Cada perfume con stock recibe puntos según las respuestas:
 *  - Aromas que le gustan (familias olfativas marcadas en el panel) → lo que más pesa
 *  - Cuándo lo usará (día, noche, citas, verano) → suma a ciertas familias
 *  - Intensidad (suave o que dure) → familias ligeras o intensas; los árabes suman en "que dure"
 *  - Para quién → filtra por género (los unisex sirven para todos)
 *  - Cómo comprarlo → decants, frascos o ambos
 * Se recomiendan los 3 con más puntos; si empatan, gana el más vendido.
 */
class PerfumeQuiz
{
    public const RESULTS = 3;

    /** Invitación al test en el inicio: textos e imagen (se editan en /admin → Sitio web → Test de perfumes) */
    public static function homeSettings(): array
    {
        $saved = array_filter((array) Setting::get('test_inicio', []), fn ($v) => $v !== null);
        $s = array_replace(config('tienda.test_inicio'), $saved);
        // La imagen se puede quitar: si se guardó vacía, no vuelve a aparecer
        if (array_key_exists('imagen', (array) Setting::get('test_inicio', []))) {
            $s['imagen'] = Setting::get('test_inicio')['imagen'] ?: null;
        }

        return $s;
    }

    /** Lo que recibe la invitación del inicio (null si está oculta) */
    public static function forHome(): ?array
    {
        $s = static::homeSettings();
        if (! $s['activo']) {
            return null;
        }

        return [
            'kicker' => $s['etiqueta'],
            'title' => $s['titulo'],
            'accent' => $s['titulo_acento'],
            'text' => $s['texto'],
            'button' => $s['boton'] ?: 'Hacer el test',
            'image' => $s['imagen'] ? Storage::disk(Product::imageDisk())->url($s['imagen']) : null,
        ];
    }

    /** Preguntas en orden. 'varios' = puede elegir hasta 'max' opciones */
    public static function questions(): array
    {
        return [
            'para' => [
                'titulo' => '¿Para quién es el perfume?',
                'tipo' => 'uno',
                'opciones' => [
                    'hombre' => ['Hombre', 'Fragancias masculinas y unisex'],
                    'mujer' => ['Mujer', 'Fragancias femeninas y unisex'],
                    'unisex' => ['Me da igual', 'Muéstrame de todo'],
                ],
            ],
            'momento' => [
                'titulo' => '¿Cuándo lo usarás más?',
                'tipo' => 'uno',
                'opciones' => [
                    'diario' => ['Día a día', 'Trabajo, estudios, oficina'],
                    'noche' => ['Noches y salidas', 'Fiestas, reuniones, salir con amigos'],
                    'citas' => ['Citas y ocasiones especiales', 'Para dejar huella'],
                    'verano' => ['Verano y calor', 'Algo ligero y refrescante'],
                ],
            ],
            'aromas' => [
                'titulo' => '¿Qué aromas te gustan?',
                'subtitulo' => 'Elige uno o dos',
                'tipo' => 'varios',
                'max' => 2,
                'opciones' => [
                    'dulce' => ['Dulce', 'Vainilla, caramelo, golosinas'],
                    'fresco' => ['Fresco', 'Cítricos, limpio, marino'],
                    'amaderado' => ['Amaderado', 'Maderas, cuero, oud'],
                    'oriental' => ['Oriental y especiado', 'Ámbar, canela, especias'],
                    'floral' => ['Floral', 'Rosas, jazmín, flores blancas'],
                    'frutal' => ['Frutal', 'Frutas jugosas y alegres'],
                ],
            ],
            'intensidad' => [
                'titulo' => '¿Qué tan intenso lo quieres?',
                'tipo' => 'uno',
                'opciones' => [
                    'suave' => ['Suave y discreto', 'Que se sienta solo de cerca'],
                    'equilibrado' => ['Equilibrado', 'Ni mucho ni poco'],
                    'intenso' => ['Que se note y dure', 'Que deje estela todo el día'],
                ],
            ],
            'formato' => [
                'titulo' => '¿Cómo prefieres comprarlo?',
                'tipo' => 'uno',
                'opciones' => [
                    'decant' => ['Decant para probarlo', 'Desde 3 ml, ideal para conocerlo'],
                    'frasco' => ['Frasco completo', 'El perfume original entero'],
                    'cualquiera' => ['Me da igual', 'Muéstrame lo que más me va'],
                ],
            ],
        ];
    }

    /** Reglas de validación de las respuestas */
    public static function rules(): array
    {
        $q = static::questions();
        $in = fn (string $key) => 'in:'.implode(',', array_keys($q[$key]['opciones']));

        return [
            'para' => ['required', $in('para')],
            'momento' => ['required', $in('momento')],
            'aromas' => ['required', 'array', 'min:1', 'max:'.$q['aromas']['max']],
            'aromas.*' => ['distinct', $in('aromas')],
            'intensidad' => ['required', $in('intensidad')],
            'formato' => ['required', $in('formato')],
        ];
    }

    /** Puntos que da cada familia según el momento de uso (se toma la mejor del perfume) */
    private const MOMENTO = [
        'diario' => ['fresco' => 15, 'floral' => 10, 'frutal' => 8, 'amaderado' => 5],
        'noche' => ['oriental' => 15, 'amaderado' => 13, 'dulce' => 12],
        'citas' => ['dulce' => 15, 'oriental' => 12, 'floral' => 10, 'amaderado' => 8],
        'verano' => ['fresco' => 15, 'frutal' => 12, 'floral' => 6],
    ];

    private const LIGERAS = ['fresco', 'floral', 'frutal'];

    private const INTENSAS = ['oriental', 'amaderado', 'dulce'];

    /** "dulce" → "dulces" (para las frases de recomendación) */
    private const PLURAL = [
        'dulce' => 'dulces', 'fresco' => 'frescos', 'amaderado' => 'amaderados',
        'oriental' => 'orientales', 'floral' => 'florales', 'frutal' => 'frutales',
    ];

    private const FRASE_MOMENTO = [
        'diario' => 'ideal para el día a día',
        'noche' => 'perfecto para la noche',
        'citas' => 'pensado para dejar huella',
        'verano' => 'refrescante para el calor',
    ];

    /**
     * Recomendación: los 3 perfumes con más afinidad.
     *
     * @return array<int, array{product: Product, match: int, reason: string}>
     */
    public static function recommend(array $a): array
    {
        $candidates = Product::query()->active()
            ->whereHas('variants', fn ($v) => $v->where('stock', '>', 0))
            ->with(['category', 'variants'])
            ->get();

        // Primero con todas las condiciones; si no alcanzan 3, se relaja el formato y luego el género
        foreach ([[true, true], [false, true], [false, false]] as [$useFormat, $useGender]) {
            $ranked = static::rank($candidates, $a, $useFormat, $useGender);
            if ($ranked->count() >= static::RESULTS) {
                break;
            }
        }

        return $ranked->take(static::RESULTS)->values()->all();
    }

    private static function rank(Collection $products, array $a, bool $useFormat, bool $useGender): Collection
    {
        $scored = $products
            ->filter(function (Product $p) use ($a, $useFormat, $useGender) {
                $type = $p->category?->type;
                if ($useFormat && $a['formato'] === 'decant' && $type !== 'decant') {
                    return false;
                }
                if ($useFormat && $a['formato'] === 'frasco' && $type !== 'perfume') {
                    return false;
                }
                if ($useGender && $a['para'] !== 'unisex' && ! in_array($p->gender, [$a['para'], 'unisex'], true)) {
                    return false;
                }

                return true;
            })
            ->map(fn (Product $p) => static::score($p, $a));

        // Frasco y decant del mismo perfume: se muestra solo uno (el decant si el cliente "quiere probar")
        $scored = $scored
            ->groupBy(fn ($x) => mb_strtolower($x['product']->brand.'|'.$x['product']->name))
            ->map(fn ($same) => $same->sortByDesc(fn ($x) => [$x['points'], $x['product']->category?->type === 'decant' ? 1 : 0])->first());

        return $scored
            ->sort(fn ($x, $y) => [$y['points'], $y['product']->units_sold, (int) $y['product']->is_featured, $x['product']->name]
                <=> [$x['points'], $x['product']->units_sold, (int) $x['product']->is_featured, $y['product']->name])
            ->values()
            ->map(fn ($x) => ['product' => $x['product'], 'match' => $x['match'], 'reason' => $x['reason']]);
    }

    /** Puntos de un perfume para estas respuestas, su porcentaje de afinidad y la frase de "por qué" */
    private static function score(Product $p, array $a): array
    {
        $groups = Families::normalize($p->family_groups);
        $points = 0;
        $max = 0;
        $reasons = [];

        // 1. Aromas que le gustan (lo que más pesa): tener uno de los elegidos ya cuenta casi todo,
        //    y tener los dos suma un extra (pocos perfumes son, por ejemplo, florales y frutales a la vez)
        $hits = array_values(array_intersect($a['aromas'], $groups));
        $points += $hits ? 40 + 15 * (count($hits) - 1) : 0;
        $max += 40 + 15 * (count($a['aromas']) - 1);
        if ($hits) {
            $reasons[] = 'Aromas '.static::join(array_map(fn ($h) => static::PLURAL[$h], $hits)).' como te gustan';
        }

        // 2. Cuándo lo usará
        $moment = collect($groups)->map(fn ($g) => self::MOMENTO[$a['momento']][$g] ?? 0)->max() ?? 0;
        $points += $moment;
        $max += 15;
        if ($moment >= 10) {
            $reasons[] = static::FRASE_MOMENTO[$a['momento']];
        }

        // 3. Intensidad
        $arabe = $p->category?->origin === 'arabe';
        if ($a['intensidad'] === 'suave') {
            $ok = (bool) array_intersect($groups, self::LIGERAS);
            $points += $ok ? 12 : 0;
            $max += 12;
            if ($ok && ! $hits) {
                $reasons[] = 'suave y fácil de llevar';
            }
        } elseif ($a['intensidad'] === 'intenso') {
            $points += (array_intersect($groups, self::INTENSAS) ? 12 : 0) + ($arabe ? 6 : 0);
            $max += 18;
            if ($arabe) {
                $reasons[] = 'árabe, de larga duración';
            }
        } else {
            $points += 9;
            $max += 9;
        }

        // 4. Para quién (el género exacto suma un poco más que unisex)
        $points += match (true) {
            $a['para'] === 'unisex' => $p->gender === 'unisex' ? 5 : 3,
            $p->gender === $a['para'] => 5,
            default => 3,
        };
        $max += 5;

        $ratio = $max > 0 ? $points / $max : 0;
        $reason = $reasons ? ucfirst(implode(' · ', array_slice($reasons, 0, 2))) : 'Una de nuestras fragancias más pedidas';

        return [
            'product' => $p,
            'points' => $points,
            'match' => (int) max(50, min(99, round($ratio * 100))),
            'reason' => $reason,
        ];
    }

    /** ['dulces', 'amaderados'] → "dulces y amaderados" */
    private static function join(array $words): string
    {
        return count($words) > 1 ? implode(', ', array_slice($words, 0, -1)).' y '.end($words) : ($words[0] ?? '');
    }

    /**
     * Decants de los perfumes recomendados (si recomendó un frasco, se usa su decant),
     * para el botón "Pruébalos en un combo". Vacío si no alcanzan para un combo libre.
     */
    public static function comboDecants(array $results): array
    {
        $settings = ComboLibre::settings();
        if (! $settings['activo']) {
            return [];
        }
        $ids = [];
        foreach ($results as $r) {
            $p = $r['product'];
            if ($p->category?->type === 'decant') {
                $ids[] = $p->id;

                continue;
            }
            $twin = ComboLibre::products()->where('brand', $p->brand)->where('name', $p->name)->value('products.id');
            if ($twin) {
                $ids[] = $twin;
            }
        }
        $ids = array_values(array_unique($ids));

        return count($ids) >= $settings['minimo'] ? $ids : [];
    }

    /** Resumen de las respuestas en palabras: "Hombre · Noches y salidas · Dulce y Amaderado · …" */
    public static function summary(array $a): string
    {
        $q = static::questions();
        $label = fn (string $key, string $value) => $q[$key]['opciones'][$value][0] ?? $value;

        return implode(' · ', [
            $label('para', $a['para']),
            $label('momento', $a['momento']),
            static::join(array_map(fn ($x) => $label('aromas', $x), $a['aromas'])),
            $label('intensidad', $a['intensidad']),
            $label('formato', $a['formato']),
        ]);
    }
}
