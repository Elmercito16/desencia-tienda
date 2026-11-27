<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\QuizResponse;
use App\Services\PerfumeQuiz;
use Illuminate\Http\Request;

/** Test "Encuentra tu perfume ideal" (página /encuentra-tu-perfume) */
class QuizController extends Controller
{
    /** Recibe las respuestas, guarda el test (sin datos personales) y devuelve los 3 perfumes recomendados */
    public function store(Request $request)
    {
        $answers = $request->validate(PerfumeQuiz::rules());
        $answers['aromas'] = array_values($answers['aromas']);
        $results = PerfumeQuiz::recommend($answers);

        $response = QuizResponse::create([
            ...$answers,
            'recommended' => array_map(fn ($r) => $r['product']->id, $results),
        ]);

        $combo = PerfumeQuiz::comboDecants($results);
        $lines = collect($results)->map(fn ($r, $i) => ($i + 1).') '.$r['product']->brand.' '.$r['product']->name." ({$r['match']}%)")->implode("\n");
        $message = 'Hola '.config('tienda.nombre').", hice el test de perfumes y me salió:\n$lines\n\n"
            .'Mis respuestas: '.PerfumeQuiz::summary($answers)."\n\n¿Cuál me recomiendas?";

        return response()->json([
            'token' => $response->token,
            'summary' => PerfumeQuiz::summary($answers),
            'results' => array_map(fn ($r) => [
                'product' => (new ProductResource($r['product']))->resolve($request),
                'match' => $r['match'],
                'reason' => $r['reason'],
            ], $results),
            'combo_url' => $combo ? route('combos', 'libre').'?decants='.implode(',', $combo) : null,
            'whatsapp_url' => 'https://wa.me/'.config('tienda.whatsapp').'?text='.rawurlencode($message),
        ], 201);
    }

    /** Lo que hizo después de ver sus resultados (para las estadísticas): añadir, combo o WhatsApp */
    public function event(Request $request, string $token)
    {
        $data = $request->validate(['type' => ['required', 'in:add,combo,whatsapp']]);
        $field = ['add' => 'clicked_add', 'combo' => 'clicked_combo', 'whatsapp' => 'clicked_whatsapp'][$data['type']];

        QuizResponse::where('token', $token)->where($field, false)->update([$field => true]);

        return response()->noContent();
    }
}
