<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Http\Resources\ComboResource;
use App\Http\Resources\ProductResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Complaint;
use App\Models\CustomerPhoto;
use App\Models\Faq;
use App\Services\Negocio;
use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\BestSellers;
use App\Services\CatalogQuery;
use App\Services\ComboLibre;
use App\Services\Families;
use App\Services\PerfumeQuiz;
use App\Services\PreparationVideo;
use App\Services\ShareImage;
use App\Services\StructuredData;
use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Inertia;
use Inertia\Response;

/** Páginas de la tienda. Cada método entrega los datos a un componente de resources/js/Pages */
class StoreController extends Controller
{
    public function home(): Response
    {
        // Más vendidos automáticos (ventas pagadas de los últimos 90 días). Se recalculan una vez al día
        // y cada vez que un pedido se paga o se cancela. Mientras haya pocas ventas, la lista se completa
        // con los destacados, pero la etiqueta "Más vendido" solo la llevan los que de verdad se vendieron.
        BestSellers::refreshDaily();

        return Inertia::render('Home', [
            // Banners del carrusel (se administran en /admin → Sitio web → Banners del inicio)
            'banners' => Banner::visible()->get()->map->toSlide()->values(),
            // Reseñas de clientes (se administran en /admin → Sitio web → Reseñas de clientes)
            'testimonials' => Testimonial::visible()->limit(12)->get()->map->toCard()->values(),
            // Galería "Nuestros clientes" (se administra en /admin → Sitio web → Nuestros clientes)
            'customers' => CustomerPhoto::forHome(),
            // "Así preparamos tu pedido": video de TikTok + texto (/admin → Sitio web → Video de preparación)
            'preparation' => PreparationVideo::forHome(),
            // Invitación al test "Encuentra tu perfume ideal" (/admin → Sitio web → Test de perfumes)
            'quizCta' => PerfumeQuiz::forHome(),
            // Cinta de marcas del inicio (salen de los productos visibles)
            'brands' => Product::active()->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand')->values(),
            'bestSellers' => $this->data(ProductResource::collection(
                CatalogQuery::query(['type' => 'perfume'])->limit(8)->get()
            )),
            'topDecants' => $this->data(ProductResource::collection(
                CatalogQuery::query(['type' => 'decant'])->limit(4)->get()
            )),
        ])->withViewData(['jsonld' => StructuredData::store()]);
    }

    public function catalog(): Response
    {
        $sections = Category::withCount(['products' => fn ($q) => $q->active()])
            ->orderBy('sort_order')->get()
            ->map(fn (Category $c) => [
                'category' => $this->data(new CategoryResource($c)),
                'products' => $this->data(ProductResource::collection(
                    CatalogQuery::query(['category' => $c->slug])->limit(4)->get()
                )),
            ]);

        return Inertia::render('Catalog', ['sections' => $sections]);
    }

    public function category(Request $request, string $slug): Response
    {
        // Una sola consulta para la sección y la lista de secciones (cada consulta a Supabase cuenta)
        $categories = Category::orderBy('sort_order')->get();
        $category = $categories->firstWhere('slug', $slug) ?? abort(404);
        $filters = [
            'gender' => $request->string('gender')->toString(),
            'sort' => $request->string('sort', 'relevance')->toString(),
            'q' => $request->string('q')->toString(),
            'family' => array_key_exists($request->string('family')->toString(), Families::groups()) ? $request->string('family')->toString() : '',
        ];

        return Inertia::render('Category', [
            'category' => $this->data(new CategoryResource($category)),
            'categories' => $categories->map->only(['name', 'slug'])->values(),
            'products' => $this->data(ProductResource::collection(
                CatalogQuery::query([...$filters, 'category' => $slug])->limit(120)->get()
            )),
            'filters' => $filters,
            // Botones "Familia olfativa" con cuántos perfumes hay de cada una en esta sección.
            // Es una función: al filtrar (recarga parcial) no se vuelve a calcular.
            'families' => fn () => Families::counts(
                Product::active()->where('category_id', $category->id)->pluck('family_groups')
            ),
        ]);
    }

    public function product(string $slug): Response
    {
        $product = Product::active()->where('slug', $slug)->with(['category', 'variants'])->firstOrFail();

        $twin = $product->twin();

        return Inertia::render('Product', [
            'product' => $this->data(new ProductResource($product)),
            'related' => $this->data(ProductResource::collection($product->related())),
            'twin' => $twin ? $this->data(new ProductResource($twin)) : null,
        ])->withViewData(['meta' => $meta = $this->productMeta($product), 'jsonld' => StructuredData::product($product, $meta['image'])]);
    }

    /**
     * Vista previa al compartir el producto por WhatsApp o Facebook: su foto, nombre y precio.
     * Va en el HTML (app.blade.php) porque WhatsApp no ejecuta JavaScript.
     */
    private function productMeta(Product $product): array
    {
        $money = fn ($n) => 'S/ '.number_format((float) $n, 2);
        $isDecant = $product->category?->type === 'decant';
        $cheapest = $product->variants->sortBy(fn ($v) => $v->finalPrice())->first();
        $sizes = $product->variants->pluck('size_ml')->unique()->sort()->values();

        $price = '';
        if ($cheapest) {
            $price = ($product->variants->count() > 1 ? 'desde ' : '').$money($cheapest->finalPrice());
            if ($cheapest->sale_price !== null && $cheapest->sale_price < $cheapest->price) {
                $price .= ' (antes '.$money($cheapest->price).')';
            }
        }
        $name = ($isDecant ? 'Decant ' : '').trim("{$product->brand} {$product->name}");
        $sizeText = $sizes->count() > 1
            ? $sizes->slice(0, -1)->implode(', ').' y '.$sizes->last().' ml'
            : ($sizes->first() ? $sizes->first().' ml' : '');

        $description = collect([
            $product->notes,
            $isDecant ? "Decant de $sizeText, sellado a mano" : "Frasco original de $sizeText",
            'Envíos por Shalom a todo el Perú',
        ])->filter()->implode('. ').'.';

        return [
            'title' => $name.($price ? " · $price" : '').' | '.config('tienda.nombre'),
            'description' => $description,
            'image' => ShareImage::url($product) ?? url('/img/og-imagen.png?v=2'),
            'url' => route('product', $product->slug),
            'type' => 'product',
            'price' => $cheapest?->finalPrice(),
        ];
    }

    public function promotions(): Response
    {
        return Inertia::render('Promotions', [
            'products' => $this->data(ProductResource::collection(
                CatalogQuery::query(['on_sale' => true, 'sort' => 'name'])->get()
            )),
            'combos' => $this->data(ComboResource::collection(Combo::where('is_active', true)->orderBy('price')->get())),
        ]);
    }

    /** Preguntas frecuentes agrupadas por tema (se administran en /admin → Sitio web → Preguntas frecuentes) */
    public function faq(): Response
    {
        $faqs = Faq::visible()->get();

        $groups = collect(Faq::GROUPS)
            ->map(fn (string $title, string $key) => [
                'key' => $key,
                'title' => $title,
                'items' => $faqs->where('group', $key)
                    ->map(fn (Faq $f) => ['id' => $f->id, 'question' => $f->question, 'answer' => $f->answerText()])
                    ->values()->all(),
            ])
            ->filter(fn ($g) => count($g['items']) > 0)
            ->values();

        return Inertia::render('Faq', ['groups' => $groups]);
    }

    /** Test "Encuentra tu perfume ideal" (las respuestas se envían a /api/quiz) */
    public function quiz(): Response
    {
        $questions = collect(PerfumeQuiz::questions())->map(fn ($q, $key) => [
            'key' => $key,
            'title' => $q['titulo'],
            'subtitle' => $q['subtitulo'] ?? null,
            'multiple' => $q['tipo'] === 'varios',
            'max' => $q['max'] ?? 1,
            'options' => collect($q['opciones'])->map(fn ($o, $value) => ['value' => $value, 'label' => $o[0], 'hint' => $o[1]])->values(),
        ])->values();

        return Inertia::render('Quiz', ['questions' => $questions])->withViewData(['meta' => [
            'title' => 'Encuentra tu perfume ideal en 1 minuto | '.config('tienda.nombre'),
            'description' => 'Responde 5 preguntas y te recomendamos los perfumes y decants que van contigo.',
        ]]);
    }

    /** Mis favoritos (la lista vive en el navegador del cliente; los productos se piden a /api/products?ids=…) */
    public function favorites(): Response
    {
        return Inertia::render('Favorites');
    }

    /** Formulario del Libro de Reclamaciones virtual */
    public function complaintForm(): Response
    {
        return Inertia::render('Complaints', [
            'negocio' => Negocio::publicos(),
            'types' => collect(Complaint::TYPES)->map(fn ($label, $key) => ['value' => $key, 'label' => $label, 'help' => Complaint::TYPE_HELP[$key]])->values(),
            'documentTypes' => Complaint::DOCUMENT_TYPES,
            'channels' => Complaint::CHANNELS,
            'today' => LocalTime::now()->format('d/m/Y'),
        ]);
    }

    /** Constancia de una hoja de reclamación (enlace privado que recibe el consumidor) */
    public function complaint(string $token): Response
    {
        $complaint = Complaint::where('token', $token)->firstOrFail();

        return Inertia::render('ComplaintReceipt', [
            'complaint' => $complaint->toPublicArray(),
            'negocio' => Negocio::publicos(),
        ]);
    }

    /** Política de privacidad y Términos y condiciones (se editan en /admin → Sitio web → Datos legales) */
    public function legal(string $page): Response
    {
        return Inertia::render('Legal', [
            'title' => Negocio::PAGES[$page],
            'html' => Negocio::pagina($page),
            'negocio' => Negocio::publicos(),
        ]);
    }

    public function combos(?string $slug = null): Response
    {
        $libre = ComboLibre::settings();
        $isLibre = $slug === 'libre';
        abort_if($isLibre && ! $libre['activo'], 404);

        $combo = $slug && ! $isLibre ? Combo::where('is_active', true)->where('slug', $slug)->firstOrFail() : null;
        $options = match (true) {
            $isLibre => ComboLibre::products()->get(),
            $combo !== null => $combo->eligibleProducts()->get(),
            default => null,
        };

        return Inertia::render('Combos', [
            'combos' => $this->data(ComboResource::collection(Combo::where('is_active', true)->orderBy('price')->get())),
            'combo' => $combo ? $this->data(new ComboResource($combo)) : null,
            // Combo libre: ajustes (mínimo, máximo y descuentos) que se editan en el panel
            'libre' => $libre['activo'] ? [...$libre, 'imagen_url' => ComboLibre::imageUrl($libre)] : null,
            'mode' => $isLibre ? 'libre' : ($combo ? 'fijo' : null),
            'options' => $options ? $this->data(ProductResource::collection($options)) : [],
        ]);
    }

    public function checkout(): Response
    {
        return Inertia::render('Checkout');
    }

    public function order(string $code): Response
    {
        $order = Order::with('items')->where('code', $code)->firstOrFail();

        return Inertia::render('Order', ['order' => $order->toPublicArray()]);
    }

    /** Convierte un API Resource en un arreglo simple (igual que lo entrega la API) */
    private function data(JsonResource $resource): array
    {
        return $resource->response()->getData(true)['data'];
    }
}
