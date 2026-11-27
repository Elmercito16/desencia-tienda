<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ComboResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Product;
use App\Services\CatalogQuery;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function settings()
    {
        return response()->json(config('tienda'));
    }

    public function categories()
    {
        return CategoryResource::collection(
            Category::withCount(['products' => fn ($q) => $q->active()])->orderBy('sort_order')->get()
        );
    }

    public function category(string $slug)
    {
        return new CategoryResource(Category::where('slug', $slug)->firstOrFail());
    }

    /** Listado con filtros (lo usa el buscador). Ver App\Services\CatalogQuery */
    public function products(Request $request)
    {
        $perPage = min(60, max(1, (int) $request->input('per_page', 24)));
        $query = CatalogQuery::query($request->only(['category', 'type', 'origin', 'gender', 'q', 'family', 'ids', 'on_sale', 'featured', 'best_seller', 'sort']));

        return ProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function product(string $slug)
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'variants'])->firstOrFail();

        $twin = $product->twin();

        return (new ProductResource($product))->additional([
            'related' => ProductResource::collection($product->related()),
            'twin' => $twin ? new ProductResource($twin) : null,
        ]);
    }

    public function promotions()
    {
        $products = Product::active()->onSale()->with(['category', 'variants'])->orderBy('name')->get();

        return response()->json([
            'products' => ProductResource::collection($products),
            'combos' => ComboResource::collection(Combo::where('is_active', true)->orderBy('price')->get()),
        ]);
    }
}
