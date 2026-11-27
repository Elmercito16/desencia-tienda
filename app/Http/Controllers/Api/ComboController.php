<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ComboResource;
use App\Http\Resources\ProductResource;
use App\Models\Combo;

class ComboController extends Controller
{
    public function index()
    {
        return ComboResource::collection(Combo::where('is_active', true)->orderBy('price')->get());
    }

    /** Devuelve el combo y los decants que se pueden elegir en él */
    public function show(string $slug)
    {
        $combo = Combo::where('is_active', true)->where('slug', $slug)->firstOrFail();

        return (new ComboResource($combo))->additional([
            'options' => ProductResource::collection($combo->eligibleProducts()->get()),
        ]);
    }
}
