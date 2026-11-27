<?php

namespace Tests\Feature;

use App\Filament\Pages\ComboLibreSettings;
use App\Filament\Resources\BannerResource\Pages\CreateBanner;
use App\Filament\Resources\BannerResource\Pages\EditBanner;
use App\Services\BestSellers;
use App\Services\PreparationVideo;
use App\Filament\Pages\PaymentSettings;
use App\Filament\Pages\QuizStatsPage;
use App\Filament\Pages\QuizHomeSettings;
use App\Models\QuizResponse;
use App\Services\PerfumeQuiz;
use App\Services\QuizStats;
use App\Services\OrderPrint;
use App\Models\Category;
use App\Filament\Pages\PreparationSettings;
use Illuminate\Support\Facades\Http;
use App\Services\SalesReport;
use App\Services\SalesReportExport;
use App\Filament\Pages\SalesReportPage;
use Carbon\CarbonImmutable;
use App\Services\Families;
use App\Models\StockAlert;
use App\Filament\Resources\StockAlertResource;
use App\Services\ComboLibre;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Banner;
use App\Models\Testimonial;
use App\Models\Faq;
use App\Models\Complaint;
use App\Models\Setting;
use App\Mail\ComplaintFiled;
use App\Mail\ComplaintAnswered;
use App\Filament\Pages\LegalSettings;
use App\Filament\Resources\ComplaintResource;
use App\Filament\Resources\ComplaintResource\Pages\ViewComplaint;
use Illuminate\Support\Facades\Mail;
use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\TestimonialResource\Pages\CreateTestimonial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\Combo;
use App\Services\Inventory;
use Livewire\Livewire;
use App\Models\CustomerPhoto;
use App\Filament\Resources\CustomerPhotoResource\Pages\ManageCustomerPhotos;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TiendaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite(); // las pruebas no necesitan compilar el React
        Storage::fake('public'); // las imágenes que se generan (p. ej., para compartir) no tocan la carpeta real
        $this->seed(CatalogSeeder::class);
    }

    public function test_lista_las_cuatro_categorias(): void
    {
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_filtra_productos_por_categoria(): void
    {
        $res = $this->getJson('/api/products?category=decants-arabes')->assertOk();
        foreach ($res->json('data') as $p) {
            $this->assertSame('decants-arabes', $p['category']['slug']);
        }
    }

    public function test_buscador_encuentra_texto_y_no_usa_comodines(): void
    {
        $res = $this->getJson('/api/products?q=KHAMRAH')->assertOk();
        $this->assertContains('lattafa-khamrah', array_column($res->json('data'), 'slug'));

        // "%" y "_" se buscan como texto, no devuelven todo el catálogo
        $this->getJson('/api/products?q=%25')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/products?q=_')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_cotiza_carrito_con_precio_del_servidor_y_envio_gratis(): void
    {
        $variant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('slug', 'perfumes-disenador'))->first();

        $res = $this->postJson('/api/cart/quote', [
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 1]],
            'shipping_zone' => 'provincia',
        ])->assertOk();

        $this->assertEquals($variant->finalPrice(), $res->json('subtotal'));
        $this->assertEquals(0, $res->json('shipping')); // supera S/ 150
    }

    public function test_combo_requiere_cantidad_exacta(): void
    {
        $combo = Combo::where('slug', 'combo-arabe-x3')->first();
        $ids = $combo->eligibleProducts()->limit(2)->pluck('id')->all();

        $res = $this->postJson('/api/cart/quote', [
            'items' => [['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $ids, 'quantity' => 1]],
        ])->assertOk();

        $this->assertNotEmpty($res->json('errors'));
    }

    public function test_crea_pedido_y_descuenta_stock(): void
    {
        $combo = Combo::where('slug', 'combo-arabe-x3')->first();
        $ids = $combo->eligibleProducts()->limit(3)->pluck('id')->all();
        $v = ProductVariant::where('product_id', $ids[0])->where('size_ml', 5)->first();
        $before = $v->stock;

        $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba',
            'email' => 'cliente@example.com',
            'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma', 'address' => 'Agencia Shalom Cayma',
            'payment_method' => 'yape',
            'items' => [['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $ids, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('total', 60); // 45 + 15 de envío por Shalom

        $this->assertSame($before - 1, $v->fresh()->stock);
    }

    public function test_whatsapp_lleva_el_resumen_completo_del_pedido(): void
    {
        $variant = ProductVariant::where('stock', '>', 0)->first();
        $code = $this->postJson('/api/orders', [
            'customer_name' => 'María Gómez', 'email' => 'maria@example.com', 'phone' => '987654321', 'document' => '45678912',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma',
            'address' => 'Agencia Shalom Cayma', 'reference' => 'Frente al parque',
            'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertCreated()->json('code');

        $order = Order::where('code', $code)->firstOrFail();
        $item = $order->items->first();

        // Cliente → tienda: el mensaje trae productos, total, pago y datos de entrega
        $this->get("/pedido/{$code}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('order.delivery.place', 'Cayma, Arequipa, Arequipa')
            ->where('order.delivery.document', '•••••912')
            ->where('order.whatsapp_url', function (string $url) use ($code, $item, $order) {
                $this->assertStringStartsWith('https://wa.me/51915183103?text=', $url);
                $text = rawurldecode(substr($url, strpos($url, '=') + 1));
                foreach (["*Pedido {$code}*", "• 2 × {$item->name}", 'Envío por Shalom', '*Total: S/ '.number_format($order->total, 2).'*',
                    'Pago: Yape', 'Nombre: María Gómez · DNI/CE 45678912', 'Destino: Cayma, Arequipa, Arequipa',
                    'Agencia Shalom / dirección: Agencia Shalom Cayma', 'Referencia: Frente al parque', "/pedido/{$code}"] as $part) {
                    $this->assertStringContainsString($part, $text);
                }

                return true;
            }));

        // Tienda → cliente (botón del panel): mismo resumen y pide confirmar los datos
        $text = rawurldecode(explode('text=', $order->whatsappUrl(summary: true))[1]);
        $this->assertStringStartsWith('https://wa.me/51987654321?', $order->whatsappUrl(summary: true));
        $this->assertStringStartsWith('Hola María, te escribimos de', $text);
        $this->assertStringContainsString("*Pedido {$code}*", $text);
        $this->assertStringContainsString('¿Nos confirmas que tus datos están correctos?', $text);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get("/admin/pedidos/{$order->id}")->assertOk()->assertSee('Enviar resumen al cliente');
    }

    public function test_solo_se_acepta_envio_por_shalom(): void
    {
        $variant = ProductVariant::where('stock', '>', 0)->first();
        $base = [
            'customer_name' => 'Cliente Prueba', 'email' => 'c@example.com', 'phone' => '987654321',
            'department' => 'Lima (provincias)', 'city' => 'Huacho', 'district' => 'Huacho', 'address' => 'Agencia Shalom',
            'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 1]],
        ];

        foreach (['lima', 'recojo'] as $zona) {
            $this->postJson('/api/orders', [...$base, 'shipping_zone' => $zona])
                ->assertUnprocessable()->assertJsonValidationErrors('shipping_zone');
        }
        $this->postJson('/api/orders', [...$base, 'shipping_zone' => 'provincia', 'payment_method' => 'contraentrega'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->postJson('/api/orders', [...$base, 'shipping_zone' => 'provincia', 'address' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('address');

        $this->postJson('/api/orders', [...$base, 'shipping_zone' => 'provincia'])->assertCreated();
        $this->get('/checkout')->assertInertia(fn (Assert $page) => $page
            ->has('tienda.zonas', 1)->has('tienda.zonas.provincia')->missing('tienda.metodos_pago.contraentrega'));
    }

    public function test_venta_y_cancelacion_quedan_en_el_historial(): void
    {
        $variant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('slug', 'perfumes-arabes'))->first();
        $before = $variant->stock;

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba',
            'email' => 'cliente@example.com',
            'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma', 'address' => 'Agencia Shalom Cayma',
            'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertCreated()->json('code');

        $order = Order::where('code', $code)->first();
        $this->assertSame($before - 2, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'venta', 'quantity' => -2]);

        $order->cancel('Cliente desistió');

        $this->assertSame('cancelado', $order->fresh()->status);
        $this->assertSame($before, $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'cancelacion', 'quantity' => 2]);
    }

    public function test_cancelar_combo_devuelve_cada_decant(): void
    {
        $combo = Combo::where('slug', 'combo-arabe-x3')->first();
        $ids = $combo->eligibleProducts()->limit(3)->pluck('id')->all();

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba', 'email' => 'c@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma', 'address' => 'Agencia Shalom Cayma', 'payment_method' => 'transferencia',
            'items' => [['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $ids, 'quantity' => 1]],
        ])->assertCreated()->json('code');

        // Plin ya no se acepta
        $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba', 'email' => 'c@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma', 'address' => 'Agencia Shalom Cayma', 'payment_method' => 'plin',
            'items' => [['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $ids, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        Order::where('code', $code)->first()->cancel();

        $this->assertSame(3, StockMovement::where('reason', 'cancelacion')->count());
    }

    public function test_cancelar_dos_veces_no_devuelve_stock_doble(): void
    {
        $variant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('slug', 'perfumes-arabes'))->first();
        $before = $variant->stock;

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba', 'email' => 'c@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Arequipa', 'city' => 'Arequipa', 'district' => 'Cayma', 'address' => 'Agencia Shalom Cayma', 'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertCreated()->json('code');

        // Dos copias del mismo pedido (como dos pestañas del panel abiertas a la vez)
        $a = Order::where('code', $code)->first();
        $b = Order::where('code', $code)->first();
        $a->cancel();
        $b->cancel();

        $this->assertSame($before, $variant->fresh()->stock);
        $this->assertSame(1, StockMovement::where('reason', 'cancelacion')->count());
    }

    public function test_editar_producto_no_pisa_el_stock(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $product = Product::whereHas('variants')->first();
        $variant = $product->variants->first();

        $page = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()]);

        // Mientras el formulario está abierto, se vende una unidad
        Inventory::adjust($variant->fresh(), -1, 'venta');
        $afterSale = $variant->fresh()->stock;

        $page->fillForm(['description' => 'Nueva descripción'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Nueva descripción', $product->fresh()->description);
        $this->assertSame($afterSale, $variant->fresh()->stock);
    }

    public function test_validar_cupon_revisa_los_items_y_tiene_limite(): void
    {
        $this->postJson('/api/coupons/validate', [
            'code' => 'NOEXISTE',
            'items' => [['type' => 'otro', 'quantity' => 999]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.type', 'items.0.quantity']);

        for ($i = 0; $i < 14; $i++) {
            $this->postJson('/api/coupons/validate', ['code' => 'NOEXISTE'])->assertOk();
        }
        $this->postJson('/api/coupons/validate', ['code' => 'NOEXISTE'])->assertTooManyRequests();
    }

    public function test_frasco_sin_foto_usa_la_foto_de_su_decant(): void
    {
        $frasco = Product::where('slug', 'lattafa-khamrah')->firstOrFail();
        $decant = $frasco->twin();
        $this->assertNotNull($decant);
        $decant->update(['image' => 'productos/khamrah.jpg']);

        $this->get('/producto/lattafa-khamrah')->assertInertia(fn (Assert $page) => $page
            ->where('product.image', '/storage/productos/khamrah.jpg')
            ->where('twin.image', '/storage/productos/khamrah.jpg'));
    }

    public function test_inicio_muestra_los_banners_del_panel(): void
    {
        // Sin banners creados, el inicio usa los de ejemplo
        $this->get('/')->assertInertia(fn (Assert $page) => $page->component('Home')->has('banners', 0));

        Banner::create(['title' => 'Segundo', 'sort_order' => 2, 'button_label' => 'Ver', 'button_link' => '/promociones']);
        Banner::create(['title' => 'Primero', 'title_accent' => 'en cursiva', 'image' => 'banners/foto.webp', 'sort_order' => 1]);
        Banner::create(['title' => 'Oculto', 'is_active' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('banners', 2)
            ->where('banners.0.title', 'Primero')
            ->where('banners.0.cta', null)
            ->where('banners.0.image', fn ($url) => str_ends_with($url, 'banners/foto.webp'))
            ->where('banners.1.cta.href', '/promociones'));
    }

    public function test_admin_sube_un_banner_desde_el_panel(): void
    {
        Storage::fake(Product::imageDisk());
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/banners')->assertOk();

        Livewire::test(CreateBanner::class)
            ->fillForm([
                'layout' => 'fondo',
                'image' => UploadedFile::fake()->image('portada.jpg', 1920, 800),
                'title' => 'Nueva colección',
                'button_label' => 'Ver ahora',
                'button_link' => '/catalogo',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $banner = Banner::firstOrFail();
        $this->assertSame('fondo', $banner->layout);
        $this->assertSame('flotar', $banner->animation); // movimiento por defecto
        Storage::disk(Product::imageDisk())->assertExists($banner->image);

        // Movimiento y video de fondo
        Livewire::test(EditBanner::class, ['record' => $banner->getRouteKey()])
            ->fillForm([
                'animation' => 'zoom',
                'video' => UploadedFile::fake()->create('portada.mp4', 2048, 'video/mp4'),
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $banner->refresh();
        $this->assertSame('zoom', $banner->animation);
        Storage::disk(Product::imageDisk())->assertExists($banner->video);

        // Al reemplazar la foto, la anterior se borra (antes quedaban archivos sueltos)
        $oldImage = $banner->image;
        Storage::disk(Product::imageDisk())->put('banners/nueva.jpg', 'x');
        $banner->update(['image' => 'banners/nueva.jpg']);
        Storage::disk(Product::imageDisk())->assertMissing($oldImage);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('banners.0.animation', 'zoom')
            ->where('banners.0.video', '/storage/'.$banner->video)
            ->where('banners.0.image', '/storage/'.$banner->image));

        // El video solo se usa con "foto de fondo"; un archivo que no es video no se acepta
        $banner->update(['layout' => 'producto']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('banners.0.video', null));
        Livewire::test(EditBanner::class, ['record' => $banner->getRouteKey()])
            ->fillForm(['layout' => 'fondo', 'video' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')])
            ->call('save')
            ->assertHasFormErrors(['video']);

        // Al borrar el banner se borran sus archivos
        $files = [$banner->image, $banner->video];
        $banner->delete();
        foreach ($files as $f) {
            Storage::disk(Product::imageDisk())->assertMissing($f);
        }

        // Un enlace inválido no se acepta
        Livewire::test(CreateBanner::class)
            ->fillForm(['title' => 'X', 'button_label' => 'Ir', 'button_link' => 'javascript:alert(1)'])
            ->call('create')
            ->assertHasFormErrors(['button_link']);
    }

    /** Variante de decant de una sección y tamaño (árabe o diseñador) */
    private function decant(string $origin, int $ml, int $skip = 0): ProductVariant
    {
        return ProductVariant::where('size_ml', $ml)
            ->whereHas('product.category', fn ($c) => $c->where('type', 'decant')->where('origin', $origin))
            ->orderBy('id')->skip($skip)->firstOrFail();
    }

    public function test_combo_libre_usa_precios_del_panel_y_descuento_por_cantidad(): void
    {
        // 3 decants mezclando casas y tamaños → −5 %
        $ids = [$this->decant('arabe', 5)->id, $this->decant('disenador', 10)->id, $this->decant('arabe', 3, 1)->id];
        // Cada decant: el menor entre su precio −5 % y su precio de oferta
        $expected = round(collect($ids)->sum(fn ($id) => ComboLibre::itemPrice(ProductVariant::find($id), 5)), 2);

        $res = $this->postJson('/api/cart/quote', ['items' => [['type' => 'custom', 'variant_ids' => $ids, 'quantity' => 1]]])->assertOk();
        $this->assertSame([], $res->json('errors'));
        $this->assertEquals($expected, $res->json('subtotal'));
        $this->assertEquals(5, $res->json('lines.0.discount_percent'));

        // 5 decants → −15 %; con 2 no alcanza el mínimo
        $five = [...$ids, $this->decant('disenador', 3)->id, $this->decant('arabe', 10)->id];
        $this->postJson('/api/cart/quote', ['items' => [['type' => 'custom', 'variant_ids' => $five, 'quantity' => 1]]])
            ->assertJsonPath('lines.0.discount_percent', 15);
        $this->assertNotEmpty($this->postJson('/api/cart/quote', [
            'items' => [['type' => 'custom', 'variant_ids' => array_slice($ids, 0, 2), 'quantity' => 1]],
        ])->json('errors'));
    }

    public function test_combo_libre_no_acepta_frascos_y_no_suma_descuentos(): void
    {
        $frasco = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'perfume'))->firstOrFail();
        $a = $this->decant('arabe', 5);
        $b = $this->decant('arabe', 5, 1);

        $this->assertNotEmpty($this->postJson('/api/cart/quote', [
            'items' => [['type' => 'custom', 'variant_ids' => [$a->id, $b->id, $frasco->id], 'quantity' => 1]],
        ])->json('errors'));

        // Un decant en oferta (−50 %) cobra su oferta, no oferta + descuento del combo
        $a->update(['sale_price' => round($a->price / 2, 2)]);
        $res = $this->postJson('/api/cart/quote', [
            'items' => [['type' => 'custom', 'variant_ids' => [$a->id, $b->id, $b->id], 'quantity' => 1]],
        ]);
        $this->assertEquals(round($a->price / 2, 2), $res->json('lines.0.selections.0.price'));
        $this->assertEquals(round($b->price * 0.95, 2), $res->json('lines.0.selections.1.price'));
    }

    public function test_pedido_con_combo_libre_descuenta_y_devuelve_stock(): void
    {
        $a = $this->decant('arabe', 3);
        $b = $this->decant('disenador', 10);
        [$stockA, $stockB] = [$a->stock, $b->stock];

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Cliente Prueba', 'email' => 'c@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Cusco', 'city' => 'Cusco', 'district' => 'Wanchaq', 'address' => 'Agencia Shalom',
            'payment_method' => 'yape',
            'items' => [['type' => 'custom', 'variant_ids' => [$a->id, $a->id, $b->id, $b->id], 'quantity' => 1]],
        ])->assertCreated()->json('code');

        $this->assertSame($stockA - 2, $a->fresh()->stock);
        $this->assertSame($stockB - 2, $b->fresh()->stock);
        $order = Order::where('code', $code)->firstOrFail();
        $item = $order->items->first();
        $this->assertSame('combo', $item->type);
        $this->assertTrue($item->meta['libre']);
        $this->assertEquals(10, $item->meta['discount_percent']); // 4 decants → −10 %

        $order->cancel();
        $this->assertSame($stockA, $a->fresh()->stock);
        $this->assertSame($stockB, $b->fresh()->stock);
    }

    public function test_pagina_y_ajustes_del_combo_libre(): void
    {
        $this->get('/arma-tu-combo/libre')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Combos')->where('mode', 'libre')->where('libre.minimo', 3)->has('options', 18));

        // El administrador cambia los descuentos desde el panel
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/combo-libre')->assertOk();
        Livewire::test(ComboLibreSettings::class)
            ->fillForm([
                'activo' => true, 'minimo' => 2, 'maximo' => 6,
                'descuentos' => [['desde' => 2, 'porcentaje' => 8], ['desde' => 4, 'porcentaje' => 20]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals(20, ComboLibre::percentFor(5));
        $this->assertEquals(8, ComboLibre::percentFor(3));

        // Si se desactiva, la tienda ya no lo muestra
        Livewire::test(ComboLibreSettings::class)->fillForm(['activo' => false])->call('save')->assertHasNoFormErrors();
        $this->get('/arma-tu-combo/libre')->assertNotFound();
        $this->get('/arma-tu-combo')->assertInertia(fn (Assert $page) => $page->where('libre', null));
    }

    public function test_imagen_del_combo_libre_desde_el_panel(): void
    {
        Storage::fake('public');
        $this->get('/arma-tu-combo')->assertInertia(fn (Assert $page) => $page->where('libre.imagen_url', null));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Livewire::test(ComboLibreSettings::class)
            ->fillForm(['imagen' => UploadedFile::fake()->image('combo.png', 800, 600)])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = ComboLibre::settings()['imagen'];
        $this->assertStringStartsWith('combos/', $path);
        Storage::disk('public')->assertExists($path);
        $this->get('/arma-tu-combo')->assertInertia(fn (Assert $page) => $page->where('libre.imagen_url', '/storage/'.$path));

        // Al quitar la foto se borra el archivo y vuelven los frasquitos
        Livewire::test(ComboLibreSettings::class)->fillForm(['imagen' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull(ComboLibre::settings()['imagen']);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_resenas_de_clientes_desde_el_panel(): void
    {
        Storage::fake('public');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('testimonials', 0));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/resenas')->assertOk();
        $this->get('/admin/resenas/create')->assertOk();
        Livewire::test(CreateTestimonial::class)
            ->fillForm([
                'photo' => UploadedFile::fake()->image('cliente.jpg', 300, 300),
                'name' => 'María G.', 'city' => 'Arequipa',
                'comment' => 'Llegó rapidísimo por Shalom y el decant dura todo el día.',
                'purchase' => 'Decant Khamrah 10 ml', 'rating' => 4, 'rating_icon' => 'decant',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $review = Testimonial::firstOrFail();
        Storage::disk('public')->assertExists($review->photo);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('testimonials', 1)
            ->where('testimonials.0.name', 'María G.')
            ->where('testimonials.0.rating', 4)
            ->where('testimonials.0.rating_icon', 'decant')
            ->where('testimonials.0.photo', '/storage/'.$review->photo));

        // Oculta: ya no se muestra. Borrada: se elimina también su foto.
        $review->update(['is_active' => false]);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('testimonials', 0));
        $photo = $review->photo;
        $review->delete();
        Storage::disk('public')->assertMissing($photo);
    }

    public function test_preguntas_frecuentes_desde_el_panel(): void
    {
        // Vienen cargadas con preguntas iniciales y con el costo de envío real puesto
        $this->get('/preguntas-frecuentes')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Faq')
            ->has('groups', 4)
            ->where('groups.0.items.0.question', '¿Qué es un decant?')
            ->where('groups.2.key', 'envios'));
        $envio = Faq::where('question', '¿Cuánto cuesta el envío?')->firstOrFail();
        $this->assertStringContainsString('S/ 15', $envio->answerText());
        $this->assertStringContainsString('S/ 150', $envio->answerText());

        // El administrador agrega una pregunta y oculta otra
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/preguntas-frecuentes')->assertOk();
        Livewire::test(CreateFaq::class)
            ->fillForm(['question' => '¿Hacen cambios?', 'answer' => 'Sí, dentro de 7 días.', 'group' => 'pagos', 'sort_order' => 99, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        $envio->update(['is_active' => false]);

        $this->get('/preguntas-frecuentes')->assertInertia(fn (Assert $page) => $page
            ->where('groups.3.items', fn ($items) => collect($items)->last()['question'] === '¿Hacen cambios?')
            ->where('groups.2.items', fn ($items) => ! collect($items)->contains('question', '¿Cuánto cuesta el envío?')));
    }

    private function hojaDeReclamo(array $extra = []): array
    {
        return [
            'type' => 'reclamo', 'name' => 'Ana Torres', 'document_type' => 'DNI', 'document_number' => '45678912',
            'address' => 'Av. Ejército 123, Cayma, Arequipa', 'phone' => '987654321', 'email' => 'ana@example.com',
            'is_minor' => false, 'item_type' => 'producto', 'amount' => 35, 'order_code' => 'des-abc123',
            'item_description' => 'Decant Khamrah 10 ml', 'detail' => 'El atomizador llegó roto dentro del paquete.',
            'request' => 'Que me envíen otro decant.', 'response_channel' => 'correo', ...$extra,
        ];
    }

    public function test_libro_de_reclamaciones_registra_numera_y_envia_copia(): void
    {
        Mail::fake();
        Setting::put('negocio', ['razon_social' => 'Elmer Trujillo Pineda', 'ruc' => '10456789123', 'direccion' => 'Arequipa', 'correo' => 'reclamos@example.com']);

        $this->get('/libro-de-reclamaciones')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Complaints')->where('negocio.ruc', '10456789123')->has('types', 2));

        // Campos obligatorios y apoderado si es menor de edad
        $this->postJson('/api/complaints', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'name', 'document_number', 'address', 'email', 'item_description', 'detail', 'request']);
        $this->postJson('/api/complaints', $this->hojaDeReclamo(['is_minor' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('guardian_name');

        $token = $this->postJson('/api/complaints', $this->hojaDeReclamo())->assertCreated()
            ->assertJsonPath('number', '000001-'.now()->year)->json('token');
        $this->postJson('/api/complaints', $this->hojaDeReclamo(['type' => 'queja']))->assertCreated()
            ->assertJsonPath('number', '000002-'.now()->year);

        $c = Complaint::where('token', $token)->firstOrFail();
        $this->assertSame('DES-ABC123', $c->order_code);
        $this->assertSame('pendiente', $c->status);
        // 15 días hábiles: nunca cae en fin de semana y queda a 19-21 días calendario
        $this->assertFalse($c->due_at->isWeekend());
        $this->assertSame(15, (int) $c->created_at->copy()->startOfDay()->diffInWeekdays($c->due_at) + ($c->created_at->isWeekend() ? 1 : 0));

        // Copia al consumidor, con copia oculta al negocio
        Mail::assertSent(ComplaintFiled::class, fn ($m) => $m->hasTo('ana@example.com') && $m->hasBcc('reclamos@example.com'));

        // Constancia privada
        $this->get("/libro-de-reclamaciones/{$token}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('ComplaintReceipt')->where('complaint.number', $c->number)->where('complaint.response', null));
        $this->get('/libro-de-reclamaciones/'.str_repeat('a', 32))->assertNotFound();
    }

    public function test_reclamo_se_responde_desde_el_panel_y_no_se_borra(): void
    {
        Mail::fake();
        $token = $this->postJson('/api/complaints', $this->hojaDeReclamo())->assertCreated()->json('token');
        $c = Complaint::where('token', $token)->firstOrFail();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/reclamaciones')->assertOk()->assertSee($c->number);
        $this->get("/admin/reclamaciones/{$c->id}")->assertOk()->assertSee('Decant Khamrah 10 ml');
        $this->assertNull(\Illuminate\Support\Facades\Route::getRoutes()->getByName('filament.admin.resources.reclamaciones.edit'));
        $this->assertFalse(ComplaintResource::canDelete($c));

        Livewire::test(ViewComplaint::class, ['record' => $c->id])
            ->callAction('responder', ['response' => 'Te enviamos un decant nuevo sin costo.', 'send_email' => true])
            ->assertHasNoActionErrors();

        $c->refresh();
        $this->assertSame('respondido', $c->status);
        $this->assertNotNull($c->responded_at);
        Mail::assertSent(ComplaintAnswered::class, fn ($m) => $m->hasTo('ana@example.com'));

        // Los dos correos se arman bien
        $copia = (new ComplaintFiled($c))->render();
        $this->assertStringContainsString("Hoja de reclamo N.º {$c->number}", $copia);
        $this->assertStringContainsString('quince (15) días hábiles improrrogables', $copia);
        $this->assertStringContainsString('Te enviamos un decant nuevo sin costo.', (new ComplaintAnswered($c))->render());
        $this->get("/libro-de-reclamaciones/{$token}")->assertInertia(fn (Assert $page) => $page
            ->where('complaint.response', 'Te enviamos un decant nuevo sin costo.')->where('complaint.status', 'respondido'));
    }

    public function test_paginas_legales_y_datos_del_negocio(): void
    {
        // Sin datos: la página avisa lo que falta
        $this->get('/terminos-y-condiciones')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Legal')->where('html', fn ($html) => str_contains($html, '[por completar]') && str_contains($html, 'S/ 15')));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/datos-legales')->assertOk();
        Livewire::test(LegalSettings::class)
            ->fillForm(['ruc' => '123'])->call('save')->assertHasFormErrors(['ruc']);
        Livewire::test(LegalSettings::class)
            ->fillForm(['razon_social' => 'Elmer Trujillo Pineda', 'ruc' => '10456789123', 'direccion' => 'Calle Mercaderes 100, Arequipa', 'correo' => 'reclamos@example.com'])
            ->call('save')->assertHasNoFormErrors();

        $this->get('/politica-de-privacidad')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('negocio.ruc', '10456789123')
            ->where('html', fn ($html) => str_contains($html, 'Elmer Trujillo Pineda (RUC 10456789123)') && ! str_contains($html, '[por completar]')));
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('negocio.razon_social', 'Elmer Trujillo Pineda'));
    }

    public function test_pedido_nuevo_avisa_en_la_campanita_del_panel(): void
    {
        // Como en la tienda real: cola en la base de datos y sin "queue:work". El aviso no debe depender de la cola.
        config(['queue.default' => 'database']);
        $admin = User::factory()->create(['is_admin' => true]);
        $cliente = User::factory()->create(['is_admin' => false]);
        $variant = ProductVariant::where('stock', '>', 0)->first();

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Rosa Quispe', 'email' => 'rosa@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Cusco', 'city' => 'Cusco', 'district' => 'Wanchaq',
            'address' => 'Agencia Shalom Wanchaq', 'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 2]],
        ])->assertCreated()->json('code');

        $this->assertSame(0, $cliente->notifications()->count()); // solo los administradores
        $aviso = $admin->notifications()->sole();
        $this->assertNull($aviso->read_at);
        $this->assertSame("Nuevo pedido {$code}", $aviso->data['title']);
        $this->assertStringContainsString('Rosa Quispe', $aviso->data['body']);
        $this->assertStringContainsString('2 productos · Yape · Cusco', $aviso->data['body']);
        $this->assertStringStartsWith('/admin/pedidos/', $aviso->data['actions'][0]['url']); // sin dominio: sirve en tu PC y en la web

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('database-notifications', false);
    }

    public function test_mas_vendidos_se_calculan_con_ventas_pagadas(): void
    {
        $frasco = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'perfume'))
            ->where('stock', '>', 5)->orderByDesc('id')->first();
        $combo = Combo::where('slug', 'combo-arabe-x3')->first();
        $ids = $combo->eligibleProducts()->limit(3)->pluck('id')->all();
        $base = [
            'customer_name' => 'Ana Ruiz', 'email' => 'ana@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Piura', 'city' => 'Piura', 'district' => 'Castilla',
            'address' => 'Agencia Shalom Castilla', 'payment_method' => 'yape',
        ];

        // El seeder marcaba algunos a mano: al recalcular sin ventas pagadas, nadie es "más vendido"
        BestSellers::refresh();
        $this->assertSame(0, Product::where('is_best_seller', true)->count());

        $code = $this->postJson('/api/orders', [...$base, 'items' => [
            ['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 3],
            ['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $ids, 'quantity' => 2],
        ]])->assertCreated()->json('code');
        $order = Order::where('code', $code)->first();

        // Pendiente de pago: todavía no cuenta
        $this->assertSame(0, $frasco->product->fresh()->units_sold);

        // Pagado: cuenta el frasco y cada decant del combo
        $order->update(['status' => 'pagado']);
        $p = $frasco->product->fresh();
        $this->assertSame(3, $p->units_sold);
        $this->assertTrue($p->is_best_seller);
        foreach ($ids as $id) {
            $this->assertSame(2, Product::find($id)->units_sold);
            $this->assertTrue(Product::find($id)->is_best_seller);
        }

        // El inicio lo muestra primero, con su etiqueta
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('bestSellers.0.id', $p->id)->where('bestSellers.0.is_best_seller', true)
            ->has('bestSellers', 8) // se completa con otros productos, sin etiqueta
            ->where('bestSellers.1.is_best_seller', false));

        // Ventas de hace más de 90 días ya no cuentan
        $this->travel(BestSellers::DAYS + 1)->days();
        BestSellers::refresh();
        $this->assertSame(0, $p->fresh()->units_sold);
        $this->travelBack();
        BestSellers::refresh();
        $this->assertSame(3, $p->fresh()->units_sold);

        // Cancelado: deja de contar
        $order->fresh()->cancel();
        $this->assertSame(0, $p->fresh()->units_sold);
        $this->assertFalse($p->fresh()->is_best_seller);
    }

    public function test_producto_compartido_muestra_su_foto_y_precio(): void
    {
        Storage::fake('public');
        $product = Product::whereHas('category', fn ($c) => $c->where('type', 'decant'))->with('variants')->first();
        $min = $product->variants->min(fn ($v) => $v->finalPrice());

        $html = $this->get("/producto/{$product->slug}")->assertOk()->getContent();
        $this->assertStringContainsString('og:title" content="Decant '.e($product->brand.' '.$product->name).' · desde S/ '.number_format($min, 2), $html);
        $this->assertStringContainsString('property="og:type" content="product"', $html);
        $this->assertStringContainsString('product:price:amount" content="'.number_format($min, 2, '.', ''), $html);
        $this->assertMatchesRegularExpression('#og:image" content="http[^"]+/storage/compartir/'.$product->id.'-[0-9a-f]{10}\.jpg"#', $html);

        // La imagen se crea una sola vez (1200 x 630) y se rehace si cambia el precio
        $files = Storage::disk('public')->files('compartir');
        $this->assertCount(1, $files);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($files[0]));
        $this->assertSame([1200, 630], [$w, $h]);
        $this->get("/producto/{$product->slug}");
        $this->assertSame($files, Storage::disk('public')->files('compartir'));
        $product->variants->first()->update(['sale_price' => 1]);
        $this->get("/producto/{$product->slug}");
        $this->assertCount(1, $nuevos = Storage::disk('public')->files('compartir'));
        $this->assertNotSame($files, $nuevos);

        // El resto de páginas usa la vista previa general con el logo nuevo
        $this->get('/')->assertSee('og-imagen.png?v=2', false)->assertSee('favicon-32.png?v=2', false);
    }

    public function test_filtro_por_familia_olfativa(): void
    {
        // "Ámbar dulce" entra en Dulce y en Oriental; "Floral lavanda" en Floral y Fresco
        $this->assertSame(['dulce', 'oriental'], Families::groupsOf('Ámbar dulce'));
        $this->assertSame(['fresco', 'floral'], Families::groupsOf('Floral lavanda'));
        $this->assertSame(['fresco', 'oriental'], Families::groupsOf('Ámbar fougère'));
        $this->assertSame([], Families::groupsOf(null));

        // Los productos del seeder solo tienen texto: se clasifican solos al guardarse
        $dulces = Product::active()->get()->filter(fn ($p) => in_array('dulce', $p->family_groups ?? [], true));
        $this->assertNotEmpty($dulces);
        $this->assertTrue($dulces->every(fn ($p) => in_array('dulce', Families::groupsOf($p->family), true)));

        $res = $this->getJson('/api/products?family=dulce&per_page=60')->assertOk();
        $this->assertEqualsCanonicalizing($dulces->pluck('id')->all(), array_column($res->json('data'), 'id'));

        // Página de una sección: botones con cantidades y filtro aplicado
        $slug = 'decants-arabes';
        $enSeccion = $dulces->filter(fn ($p) => $p->category->slug === $slug)->count();
        $this->assertGreaterThan(0, $enSeccion);
        $this->get("/catalogo/$slug?family=dulce")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('filters.family', 'dulce')
            ->has('products', $enSeccion)
            ->where('products', fn ($products) => collect($products)->every(fn ($p) => collect($p['family_groups'])->pluck('key')->contains('dulce')))
            ->where('families', fn ($f) => collect($f)->firstWhere('key', 'dulce')['count'] === $enSeccion));

        // Grupo inexistente: se ignora
        $this->get("/catalogo/$slug?family=inventado")->assertInertia(fn (Assert $page) => $page->where('filters.family', ''));

        // En el panel se elige con botones: lo elegido manda sobre el texto
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $p = $dulces->first(fn ($x) => $x->category->slug === $slug);
        Livewire::test(EditProduct::class, ['record' => $p->getRouteKey()])
            ->assertFormSet(['family_groups' => $p->family_groups])
            ->fillForm(['family_groups' => ['frutal', 'floral'], 'family' => ''])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['floral', 'frutal'], $p->fresh()->family_groups); // en el orden del filtro
        Livewire::test(EditProduct::class, ['record' => $p->getRouteKey()])
            ->fillForm(['family_groups' => []])->call('save')->assertHasFormErrors(['family_groups' => 'required']);

        $this->getJson('/api/products?family=dulce&per_page=60')->assertJsonMissing(['id' => $p->id]);
        $this->get("/producto/{$p->slug}")->assertInertia(fn (Assert $page) => $page
            ->where('product.family', 'Floral · Frutal') // sin descripción: muestra las familias marcadas
            ->where('product.family_groups.0.key', 'floral'));
    }

    public function test_avisame_cuando_llegue(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $variant = ProductVariant::where('stock', '>', 0)->first();

        // Con stock no se puede pedir aviso
        $this->postJson('/api/stock-alerts', ['variant_id' => $variant->id, 'phone' => '987654321'])
            ->assertUnprocessable()->assertJsonValidationErrors('variant_id');

        Inventory::setTo($variant, 0);
        $this->postJson('/api/stock-alerts', ['variant_id' => $variant->id, 'phone' => '12345'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->postJson('/api/stock-alerts', ['variant_id' => $variant->id, 'phone' => '+51 987 654 321', 'name' => 'Lucía Paz'])->assertCreated();
        $this->postJson('/api/stock-alerts', ['variant_id' => $variant->id, 'phone' => '987654321', 'name' => 'Lucía'])->assertCreated(); // repetido
        $this->postJson('/api/stock-alerts', ['variant_id' => $variant->id, 'phone' => '912345678'])->assertCreated();

        $this->assertSame(2, StockAlert::count());
        $lucia = StockAlert::where('phone', '987654321')->sole();
        $this->assertSame('Lucía', $lucia->name);
        $this->assertSame('esperando', $lucia->status());
        $this->assertSame(0, $admin->notifications()->count());

        // Llega stock: aviso en la campanita y quedan "listos para avisar"
        Inventory::adjust($variant->fresh(), 10, 'compra');
        $aviso = $admin->notifications()->sole();
        $this->assertStringStartsWith('Llegó stock: '.$variant->product->brand, $aviso->data['title']);
        $this->assertStringContainsString('2 clientes', $aviso->data['body']);
        $this->assertSame(2, StockAlert::ready()->count());
        $this->assertSame('2', StockAlertResource::getNavigationBadge());

        // Otro ajuste con stock ya disponible no repite el aviso
        Inventory::adjust($variant->fresh(), 5, 'compra');
        $this->assertSame(1, $admin->notifications()->count());

        // Botón WhatsApp del panel: solo administradores; marca avisado y abre el chat con el mensaje
        $this->get(route('stock-alerts.whatsapp', $lucia))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get(route('stock-alerts.whatsapp', $lucia))->assertForbidden();
        $url = $this->actingAs($admin)->get(route('stock-alerts.whatsapp', $lucia))->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/51987654321?text=', $url);
        $this->assertStringContainsString(rawurlencode('Hola Lucía'), $url);
        $this->assertStringContainsString(rawurlencode(route('product', $variant->product->slug)), $url);
        $this->assertNotNull($lucia->fresh()->notified_at);
        $this->assertSame(1, StockAlert::ready()->count());

        $this->get('/admin/avisos-de-stock')->assertOk()->assertSee('Listos para avisar');
    }

    public function test_combina_con_sugiere_decants_para_el_envio_gratis(): void
    {
        $decant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'decant'))
            ->where('stock', '>', 0)->orderBy('price')->first();
        $frasco = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'perfume'))
            ->where('stock', '>', 0)->where('price', '<', 150)->orderByDesc('price')->first();

        // Carrito con un frasco: le falta poco para el envío gratis (S/ 150)
        $items = [['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1], ['type' => 'product', 'variant_id' => $decant->id, 'quantity' => 1]];
        $res = $this->postJson('/api/cart/suggestions', ['items' => $items])->assertOk();
        $missing = round(150 - $frasco->finalPrice() - $decant->finalPrice(), 2);
        $this->assertEquals(max(0, $missing), $res->json('missing'));

        $sugs = collect($res->json('suggestions'));
        $this->assertCount(3, $sugs);
        $ids = $sugs->pluck('product.id');
        $this->assertNotContains($decant->product_id, $ids); // no repite lo que ya lleva
        // ni el decant del frasco que ya lleva
        $twin = Product::where('brand', $frasco->product->brand)->where('name', $frasco->product->name)->where('id', '!=', $frasco->product_id)->value('id');
        if ($twin) {
            $this->assertNotContains($twin, $ids);
        }
        foreach ($sugs as $s) {
            $this->assertSame('decant', $s['product']['category']['type']);
            $v = ProductVariant::find($s['variant_id']);
            $this->assertGreaterThan(0, $v->stock);
            if ($missing > 0 && $s['completes_free_shipping']) {
                $this->assertGreaterThanOrEqual($missing, $v->finalPrice());
                // el tamaño más chico que alcanza
                $smaller = $v->product->variants->filter(fn ($x) => $x->stock > 0 && $x->finalPrice() < $v->finalPrice());
                $this->assertTrue($smaller->every(fn ($x) => $x->finalPrice() < $missing));
            }
        }
        // los que completan el envío gratis van primero
        $flags = $sugs->pluck('completes_free_shipping')->all();
        $this->assertSame($flags, collect($flags)->sortDesc()->values()->all());

        // Con envío gratis ya alcanzado: sugiere el tamaño más barato
        $big = [['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 3]];
        $res = $this->postJson('/api/cart/suggestions', ['items' => $big])->assertOk();
        $this->assertEquals(0, $res->json('missing'));
        foreach ($res->json('suggestions') as $s) {
            $this->assertFalse($s['completes_free_shipping']);
            $min = ProductVariant::where('product_id', $s['product']['id'])->where('stock', '>', 0)->get()->min(fn ($x) => $x->finalPrice());
            $this->assertEquals($min, ProductVariant::find($s['variant_id'])->finalPrice());
        }
    }

    public function test_sitemap_robots_y_datos_para_google(): void
    {
        $oculto = Product::first();
        $oculto->update(['is_active' => false]);

        // Mapa del sitio: XML válido con secciones, combos y todos los productos visibles
        $res = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $this->assertNotFalse(simplexml_load_string($res->getContent())); // XML bien formado
        preg_match_all('#<url>\s*<loc>(.+?)</loc>#', $res->getContent(), $m);
        $locs = collect($m[1])->map(fn ($l) => html_entity_decode($l));
        $this->assertContains(route('home'), $locs);
        $this->assertContains(route('category', 'decants-disenador'), $locs);
        $this->assertContains(route('combos', 'libre'), $locs);
        $this->assertContains(route('faq'), $locs);
        foreach (Product::active()->get() as $p) {
            $this->assertContains(route('product', $p->slug), $locs);
        }
        $this->assertNotContains(route('product', $oculto->slug), $locs);
        $this->assertNotContains(route('checkout'), $locs);

        // robots.txt: oculta lo privado y apunta al mapa
        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        foreach (['Disallow: /admin', 'Disallow: /checkout', 'Disallow: /pedido/', 'Sitemap: '.route('sitemap')] as $line) {
            $this->assertStringContainsString($line, $robots);
        }

        // Ficha de producto: datos de Google con precio, marca y stock
        $p = Product::active()->whereHas('category', fn ($c) => $c->where('type', 'decant'))->with('variants')->first();
        $html = $this->get("/producto/{$p->slug}")->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);
        $ld = collect($m[1])->map(fn ($j) => json_decode($j, true));
        $product = $ld->firstWhere('@type', 'Product');
        $this->assertSame('Decant '.$p->brand.' '.$p->name, $product['name']);
        $this->assertSame($p->brand, $product['brand']['name']);
        $this->assertSame('AggregateOffer', $product['offers']['@type']);
        $this->assertSame('PEN', $product['offers']['priceCurrency']);
        $this->assertEquals($p->variants->min(fn ($v) => $v->finalPrice()), $product['offers']['lowPrice']);
        $this->assertSame('https://schema.org/InStock', $product['offers']['availability']);
        $this->assertCount(3, $ld->firstWhere('@type', 'BreadcrumbList')['itemListElement']);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('product', $p->slug).'">', $html);

        // Sin stock en ningún tamaño → "OutOfStock"
        $p->variants->each(fn ($v) => Inventory::setTo($v, 0));
        $html = $this->get("/producto/{$p->slug}")->getContent();
        $this->assertStringContainsString('"availability":"https://schema.org/OutOfStock"', $html);

        // Inicio: datos de la tienda. Checkout y pedidos: fuera de Google
        $this->get('/')->assertSee('"@type":"OnlineStore"', false);
        $this->get('/checkout')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/catalogo/decants-arabes?family=dulce')->assertSee('<link rel="canonical" href="'.route('category', 'decants-arabes').'">', false);
    }

    public function test_reporte_de_ventas_por_mes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-20 12:00', 'America/Lima'));

        $frasco = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'perfume'))->where('stock', '>', 5)->first();
        $frasco->update(['price' => 100, 'sale_price' => null, 'cost' => 60]);
        $decant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'decant'))->where('stock', '>', 5)->where('id', '!=', $frasco->id)->first();
        $decant->update(['price' => 20, 'sale_price' => null, 'cost' => null]); // sin costo
        $base = [
            'customer_name' => 'Ana Ruiz', 'email' => 'ana@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Cusco', 'city' => 'Cusco', 'district' => 'Wanchaq',
            'address' => 'Agencia Shalom', 'payment_method' => 'yape',
        ];
        $pedir = function (array $items, array $extra = []) use ($base) {
            $code = $this->postJson('/api/orders', [...$base, ...$extra, 'items' => $items])->assertCreated()->json('code');

            return Order::where('code', $code)->first();
        };

        // Septiembre: 1 pedido pagado (para comparar)
        $this->travelTo(CarbonImmutable::parse('2026-09-10 10:00', 'America/Lima'));
        $pedir([['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1]])->update(['status' => 'entregado']);

        // Octubre
        $this->travelTo(CarbonImmutable::parse('2026-10-05 10:00', 'America/Lima'));
        $a = $pedir([['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 2]], ['payment_method' => 'transferencia']); // 200, envío gratis
        $a->update(['status' => 'pagado']);
        $this->assertEquals(60, $a->items->first()->unit_cost); // costo guardado al vender

        $b = $pedir([['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1]]); // 100 + 15 envío
        $b->update(['status' => 'enviado']);

        // 9 p. m. del 31 de octubre en Perú (ya es 1 de noviembre en UTC): cuenta en octubre
        $this->travelTo(CarbonImmutable::parse('2026-10-31 21:00', 'America/Lima'));
        $c = $pedir([['type' => 'product', 'variant_id' => $decant->id, 'quantity' => 1]], ['department' => 'Piura']); // 20 + 15, sin costo
        $c->update(['status' => 'preparando']);
        $this->assertSame('2026-11-01', $c->created_at->utc()->format('Y-m-d'));

        $pendiente = $pedir([['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1]]); // no cuenta
        $pedir([['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1]])->cancel();

        // Si después cambia el costo, el pedido ya vendido conserva el suyo
        $frasco->update(['cost' => 90]);

        $r = SalesReport::build(SalesReport::parseMonth('2026-10'));
        $k = $r['kpis'];
        $this->assertSame('Octubre 2026', $r['label']);
        $this->assertEquals(350, $k['sales']);          // 200 + 115 + 35
        $this->assertSame(3, $k['orders']);
        $this->assertEquals(116.67, $k['avg_ticket']);
        $this->assertSame(4, $k['units']);
        $this->assertEquals(320, $k['products_gross']);
        $this->assertEquals(30, $k['shipping_charged']);
        $this->assertSame(1, $k['free_shipping_orders']);
        $this->assertEquals(15, $k['assumed_shipping']);
        $this->assertEquals(180, $k['cost']);           // 3 frascos × 60 (el decant no tiene costo)
        $this->assertEquals(105, $k['profit']);         // 300 − 180 − 15
        $this->assertEquals(94, $k['cost_coverage']);   // 300 de 320 tiene costo
        $this->assertEquals(115, $k['prev_sales']);
        $this->assertEquals(204.3, $k['sales_change']); // (350 − 115) / 115
        $this->assertSame(['count' => 1, 'amount' => 115.0], $r['pending']);
        $this->assertSame(1, $r['cancelled']['count']);

        $this->assertEquals(200 + 115, $r['daily'][4]['sales']); // día 5
        $this->assertEquals(35, $r['daily'][30]['sales']);       // día 31
        $this->assertCount(12, $r['trend']);
        $this->assertSame('2026-10', end($r['trend'])['month']);
        $this->assertEquals(115, $r['trend'][10]['sales']);      // septiembre

        $top = $r['products']->first();
        $this->assertSame($frasco->id, $top['variant_id']);
        $this->assertSame(3, $top['units']);
        $this->assertEquals(120, $top['profit']);                // 300 − 180
        $this->assertTrue($r['products']->firstWhere('variant_id', $decant->id)['missing_cost']);
        $this->assertSame(['Transferencia bancaria', 'Yape'], $r['by_payment']->pluck('label')->all());
        $this->assertSame('Cusco', $r['by_place']->first()['label']);

        // Panel: la página y el Excel
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/reporte-de-ventas?month=2026-10')->assertOk()
            ->assertSee('Octubre 2026')->assertSee('S/ 350.00')->assertSee('La ganancia está incompleta');
        Livewire::test(SalesReportPage::class)->set('month', '2026-09')->assertSee('S/ 115.00')
            ->callAction('excel')->assertFileDownloaded('ventas-desencia-2026-09.xlsx');

        $tmp = tempnam(sys_get_temp_dir(), 'x');
        SalesReportExport::make($r)->save($tmp);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $this->assertStringContainsString('Últimos 12 meses', $zip->getFromName('xl/workbook.xml'));
        $pedidos = $zip->getFromName('xl/worksheets/sheet2.xml');
        $this->assertNotFalse(simplexml_load_string($pedidos));
        $this->assertStringContainsString($a->code, $pedidos);
        $this->assertStringNotContainsString($pendiente->code, $pedidos); // solo pedidos pagados
        $zip->close();
        @unlink($tmp);

        // Sin ningún costo registrado: ganancia "—" (y no un número negativo engañoso por los envíos gratis)
        OrderItem::query()->update(['unit_cost' => null]);
        ProductVariant::query()->update(['cost' => null]);
        $sinCostos = SalesReport::build(SalesReport::parseMonth('2026-10'))['kpis'];
        $this->assertNull($sinCostos['profit']);
        $this->assertNull($sinCostos['margin']);
        $this->assertSame(0, (int) $sinCostos['cost_coverage']);
        $this->get('/admin/reporte-de-ventas?month=2026-10')->assertOk()->assertSee('— (faltan costos)');
    }

    public function test_galeria_nuestros_clientes_desde_el_panel(): void
    {
        // Sin fotos la sección no aparece
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('customers', null));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/nuestros-clientes')->assertOk()->assertSee('Subir fotos');

        // Subir varias fotos de una vez: quedan visibles y en orden
        Livewire::test(ManageCustomerPhotos::class)
            ->callAction('subir', data: ['fotos' => [
                UploadedFile::fake()->image('cliente1.jpg', 800, 800),
                UploadedFile::fake()->image('cliente2.jpg', 800, 600),
                UploadedFile::fake()->image('cliente3.jpg', 600, 800),
            ]])
            ->assertHasNoActionErrors()
            ->assertNotified('Se agregaron 3 fotos');

        $fotos = CustomerPhoto::orderBy('sort_order')->get();
        $this->assertCount(3, $fotos);
        $this->assertSame([1, 2, 3], $fotos->pluck('sort_order')->all());
        $fotos->each(fn ($f) => Storage::disk('public')->assertExists($f->image));
        $fotos[1]->update(['caption' => 'María · Arequipa']);

        // Texto general de la sección
        Livewire::test(ManageCustomerPhotos::class)
            ->callAction('texto', data: ['activo' => true, 'etiqueta' => 'Nuestros clientes', 'titulo' => 'Clientes que confían en D’esencia', 'texto' => 'Gracias por elegirnos.'])
            ->assertHasNoActionErrors();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('customers.title', 'Clientes que confían en D’esencia')
            ->where('customers.text', 'Gracias por elegirnos.')
            ->has('customers.photos', 3)
            ->where('customers.photos.0.url', '/storage/'.$fotos[0]->image)
            ->where('customers.photos.1.caption', 'María · Arequipa'));

        // Ocultar una foto, cambiar el orden, borrar (también se borra el archivo)
        $fotos[0]->update(['is_active' => false]);
        $fotos[2]->update(['sort_order' => 0]);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('customers.photos', 2)
            ->where('customers.photos.0.id', $fotos[2]->id));
        $archivo = $fotos[1]->image;
        $fotos[1]->delete();
        Storage::disk('public')->assertMissing($archivo);

        // Texto vacío: se respeta (no vuelve al texto inicial). Sección apagada: no se muestra
        Livewire::test(ManageCustomerPhotos::class)
            ->callAction('texto', data: ['activo' => true, 'etiqueta' => 'Clientes', 'titulo' => 'Ellos ya confían', 'texto' => '']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('customers.text', ''));
        Livewire::test(ManageCustomerPhotos::class)
            ->callAction('texto', data: ['activo' => false, 'etiqueta' => 'Clientes', 'titulo' => 'Ellos ya confían', 'texto' => '']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('customers', null));
    }

    public function test_video_de_preparacion_desde_el_panel(): void
    {
        // Valores iniciales: tu video de TikTok
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('preparation.player', fn ($p) => str_starts_with($p, 'https://www.tiktok.com/player/v1/7697679780564552980?'))
            ->where('preparation.steps', true)
            ->has('preparation.paragraphs', 3));

        $this->assertSame('7697679780564552980', PreparationVideo::videoId('https://www.tiktok.com/@desencia22/video/7697679780564552980?is_from_webapp=1&sender_device=pc'));
        $this->assertNull(PreparationVideo::videoId('https://www.youtube.com/watch?v=123'));
        $this->assertNull(PreparationVideo::videoId('https://malicioso.com/tiktok.com/video/7697679780564552980'));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/video-de-preparacion')->assertOk()->assertSee('tiktok.com/player/v1/7697679780564552980', false);

        // Cambiar enlace (se guarda sin parámetros de seguimiento) y textos
        Livewire::test(PreparationSettings::class)
            ->fillForm([
                'tiktok_url' => 'https://www.tiktok.com/@desencia22/video/7600000000000000001?is_from_webapp=1',
                'titulo' => 'Así armamos tu pedido',
                'texto' => "Primer párrafo.\n\nSegundo párrafo.",
                'pasos' => false,
            ])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://www.tiktok.com/@desencia22/video/7600000000000000001', Setting::get('preparacion')['tiktok_url']);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('preparation.title', 'Así armamos tu pedido')
            ->where('preparation.paragraphs', ['Primer párrafo.', 'Segundo párrafo.'])
            ->where('preparation.steps', false)
            ->where('preparation.player', fn ($p) => str_contains($p, '/player/v1/7600000000000000001')));

        // Enlace corto de la app: se busca el video completo
        Http::fake(fn ($request) => str_contains($request->url(), 'vm.tiktok.com')
            ? Http::response('', 301, ['Location' => 'https://www.tiktok.com/@desencia22/video/7611111111111111111?_r=1'])
            : Http::response('ok', 200));
        Livewire::test(PreparationSettings::class)
            ->fillForm(['tiktok_url' => 'https://vm.tiktok.com/ZMabc123/'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('https://www.tiktok.com/@desencia22/video/7611111111111111111', Setting::get('preparacion')['tiktok_url']);

        // Un enlace que no es de un video de TikTok no se acepta
        Livewire::test(PreparationSettings::class)
            ->fillForm(['tiktok_url' => 'https://www.instagram.com/p/abc/'])
            ->call('save')->assertHasErrors(['data.tiktok_url']);
        $this->assertSame('https://www.tiktok.com/@desencia22/video/7611111111111111111', Setting::get('preparacion')['tiktok_url']);

        // Video subido a la tienda (no depende de TikTok ni de bloqueadores de anuncios)
        Livewire::test(PreparationSettings::class)
            ->fillForm(['fuente' => 'archivo'])
            ->call('save')->assertHasErrors(['data.video']); // falta subirlo
        Livewire::test(PreparationSettings::class)
            ->fillForm(['fuente' => 'archivo', 'video' => UploadedFile::fake()->create('preparacion.mp4', 800, 'video/mp4')])
            ->call('save')->assertHasNoFormErrors();
        $video = Setting::get('preparacion')['video'];
        Storage::disk('public')->assertExists($video);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('preparation.video', '/storage/'.$video)
            ->where('preparation.player', null)
            ->where('preparation.tiktok_url', 'https://www.tiktok.com/@desencia22/video/7611111111111111111'));
        Livewire::test(PreparationSettings::class)
            ->fillForm(['fuente' => 'archivo', 'video' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')])
            ->call('save')->assertHasErrors();

        // Volver a TikTok: se borra el video subido
        Livewire::test(PreparationSettings::class)
            ->fillForm(['fuente' => 'tiktok', 'video' => null])
            ->call('save')->assertHasNoFormErrors();
        Storage::disk('public')->assertMissing($video);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('preparation.video', null)
            ->where('preparation.player', fn ($p) => str_contains($p, '/player/v1/7611111111111111111')));

        // Sección apagada: no aparece en el inicio
        Livewire::test(PreparationSettings::class)->fillForm(['activo' => false])->call('save');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('preparation', null));
    }

    public function test_datos_de_pago_con_qr_desde_el_panel(): void
    {
        $variant = ProductVariant::where('stock', '>', 0)->first();
        $pedir = fn (string $metodo) => $this->postJson('/api/orders', [
            'customer_name' => 'Rosa Quispe', 'email' => 'rosa@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Cusco', 'city' => 'Cusco', 'district' => 'Wanchaq',
            'address' => 'Agencia Shalom', 'payment_method' => $metodo,
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertCreated()->json('code');

        // Valores iniciales (los de siempre), sin QR
        $yape = $pedir('yape');
        $this->get("/pedido/$yape")->assertInertia(fn (Assert $page) => $page
            ->where('order.payment.type', 'yape')
            ->where('order.payment.numero', '959 165 627')
            ->where('order.payment.numero_copia', '959165627')
            ->where('order.payment.qr', null));
        $bcp = $pedir('transferencia');
        $this->get("/pedido/$bcp")->assertInertia(fn (Assert $page) => $page
            ->where('order.payment.cuenta', '310-07653979-0-83')
            ->where('order.payment.cuenta_copia', '31007653979083') // al copiar: solo números
            ->where('order.payment.cci_copia', '00231010765397908311'));

        // Desde el panel: subir el QR y cambiar datos
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/datos-de-pago')->assertOk()->assertSee('Código QR de Yape');
        Livewire::test(PaymentSettings::class)
            ->fillForm([
                'yape.qr' => UploadedFile::fake()->image('qr.png', 600, 600),
                'yape.numero' => '987 654 321',
                'yape.titular' => 'D esencia',
            ])
            ->call('save')->assertHasNoFormErrors();
        $qr = Setting::get('pagos')['yape']['qr'];
        Storage::disk('public')->assertExists($qr);
        $this->get("/pedido/$yape")->assertInertia(fn (Assert $page) => $page
            ->where('order.payment.qr', '/storage/'.$qr)
            ->where('order.payment.numero', '987 654 321')
            ->where('order.payment.titular', 'D esencia'));

        // Validaciones: celular de 9 dígitos y CCI de 20
        Livewire::test(PaymentSettings::class)
            ->fillForm(['yape.numero' => '12345', 'transferencia.cci' => '123'])
            ->call('save')->assertHasFormErrors(['yape.numero', 'transferencia.cci']);

        // Quitar el QR: se borra la imagen
        Livewire::test(PaymentSettings::class)->fillForm(['yape.qr' => null])->call('save')->assertHasNoFormErrors();
        Storage::disk('public')->assertMissing($qr);
        $this->get("/pedido/$yape")->assertInertia(fn (Assert $page) => $page->where('order.payment.qr', null));

        // "¡Quedan solo N!": la tienda recibe el límite
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('tienda.stock_urgencia', 3));
    }

    public function test_quiz_encuentra_tu_perfume(): void
    {
        $base = ['para' => 'hombre', 'momento' => 'noche', 'aromas' => ['dulce'], 'intensidad' => 'intenso', 'formato' => 'decant'];

        // Página con las 5 preguntas
        $this->get('/encuentra-tu-perfume')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Quiz')->has('questions', 5)->where('questions.2.key', 'aromas')->where('questions.2.multiple', true));

        // Recomendación: 3 decants para hombre (o unisex), con stock, y el primero es dulce
        $r = PerfumeQuiz::recommend($base);
        $this->assertCount(3, $r);
        foreach ($r as $x) {
            $this->assertSame('decant', $x['product']->category->type);
            $this->assertContains($x['product']->gender, ['hombre', 'unisex']);
            $this->assertTrue($x['product']->variants->contains(fn ($v) => $v->stock > 0));
            $this->assertGreaterThanOrEqual(50, $x['match']);
        }
        $this->assertContains('dulce', $r[0]['product']->family_groups);
        $this->assertStringContainsString('dulces', $r[0]['reason']);
        $this->assertGreaterThanOrEqual($r[1]['match'], $r[0]['match']);

        // Frasco: solo frascos. "Me da igual": nunca el frasco y el decant del mismo perfume juntos
        foreach (PerfumeQuiz::recommend([...$base, 'formato' => 'frasco']) as $x) {
            $this->assertSame('perfume', $x['product']->category->type);
        }
        $any = collect(PerfumeQuiz::recommend([...$base, 'formato' => 'cualquiera', 'aromas' => ['fresco', 'floral'], 'para' => 'unisex']));
        $this->assertSame($any->count(), $any->map(fn ($x) => $x['product']->brand.'|'.$x['product']->name)->unique()->count());

        // Lo agotado no se recomienda
        $top = $r[0]['product'];
        $top->variants->each(fn ($v) => Inventory::setTo($v, 0));
        $this->assertNotContains($top->id, collect(PerfumeQuiz::recommend($base))->pluck('product.id'));

        // API: guarda el test (sin datos personales) y devuelve combo y WhatsApp
        $res = $this->postJson('/api/quiz', $base)->assertCreated()
            ->assertJsonCount(3, 'results')
            ->assertJsonStructure(['token', 'summary', 'results' => [['product' => ['id', 'slug'], 'match', 'reason']], 'combo_url', 'whatsapp_url']);
        $saved = QuizResponse::sole();
        $this->assertSame(['dulce'], $saved->aromas);
        $this->assertSame(collect($res->json('results'))->pluck('product.id')->all(), $saved->recommended);
        $this->assertStringContainsString('/arma-tu-combo/libre?decants=', $res->json('combo_url'));
        $this->assertStringStartsWith('https://wa.me/51915183103?text=', $res->json('whatsapp_url'));
        $this->assertStringContainsString(rawurlencode('Hombre · Noches y salidas · Dulce'), $res->json('whatsapp_url'));

        // Validación
        $this->postJson('/api/quiz', [...$base, 'aromas' => ['dulce', 'fresco', 'floral']])->assertUnprocessable()->assertJsonValidationErrors('aromas');
        $this->postJson('/api/quiz', [...$base, 'para' => 'perro'])->assertUnprocessable()->assertJsonValidationErrors('para');

        // Lo que hizo después
        $this->postJson("/api/quiz/{$saved->token}/event", ['type' => 'combo'])->assertNoContent();
        $this->postJson("/api/quiz/{$saved->token}/event", ['type' => 'whatsapp'])->assertNoContent();
        $this->postJson("/api/quiz/{$saved->token}/event", ['type' => 'otro'])->assertUnprocessable();
        $saved->refresh();
        $this->assertTrue($saved->clicked_combo && $saved->clicked_whatsapp);
        $this->assertFalse($saved->clicked_add);

        // Estadísticas en el panel
        $this->postJson('/api/quiz', [...$base, 'aromas' => ['dulce', 'amaderado'], 'para' => 'mujer'])->assertCreated();
        $stats = QuizStats::build(30);
        $this->assertSame(2, $stats['total']);
        $this->assertSame(50.0, (float) $stats['combo']['pct']);
        $this->assertSame(100.0, (float) collect($stats['demand'])->firstWhere('label', 'Dulce')['pct']);
        $this->assertSame(2, collect($stats['answers']['para']['options'])->sum('count'));
        $this->assertNotEmpty($stats['products']);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/estadisticas-del-test')->assertOk()
            ->assertSee('Tests completados')->assertSee('Aromas más buscados frente a tu stock');
        Livewire::test(QuizStatsPage::class)->set('days', 7)->assertSee('Últimos tests');
    }

    public function test_imagen_y_textos_de_la_invitacion_al_test(): void
    {
        // Valores iniciales: sin imagen (se dibujan frasquitos)
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('quizCta.title', '¿No sabes cuál elegir?')->where('quizCta.image', null));

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/test-de-perfumes')->assertOk()->assertSee('Mostrar la invitación en el inicio');

        Livewire::test(QuizHomeSettings::class)
            ->fillForm(['imagen' => UploadedFile::fake()->image('frascos.png', 800, 600), 'titulo' => '¿Indeciso?', 'boton' => 'Empezar'])
            ->call('save')->assertHasNoFormErrors();
        $img = Setting::get('test_inicio')['imagen'];
        Storage::disk('public')->assertExists($img);
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('quizCta.image', '/storage/'.$img)->where('quizCta.title', '¿Indeciso?')->where('quizCta.button', 'Empezar'));

        // Quitar la imagen: se borra el archivo y vuelven los frasquitos
        Livewire::test(QuizHomeSettings::class)->fillForm(['imagen' => null])->call('save')->assertHasNoFormErrors();
        Storage::disk('public')->assertMissing($img);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('quizCta.image', null));

        // Oculta: no aparece en el inicio (el test sigue disponible)
        Livewire::test(QuizHomeSettings::class)->fillForm(['activo' => false])->call('save');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('quizCta', null));
        $this->get('/encuentra-tu-perfume')->assertOk();
    }

    public function test_galeria_de_fotos_por_producto(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $frasco = Product::whereHas('category', fn ($c) => $c->where('type', 'perfume'))->first();
        $decant = Product::create([...$frasco->only(['brand', 'name', 'gender', 'family', 'color']), 'category_id' => Category::where('type', 'decant')->value('id'), 'is_active' => true]);
        $decant->variants()->create(['size_ml' => 5, 'price' => 20, 'stock' => 5]);

        // Subir varias fotos desde el panel
        Livewire::test(EditProduct::class, ['record' => $frasco->getRouteKey()])
            ->fillForm([
                'image' => UploadedFile::fake()->image('principal.jpg'),
                'gallery' => [UploadedFile::fake()->image('caja.jpg'), UploadedFile::fake()->image('empaque.jpg')],
            ])
            ->call('save')->assertHasNoFormErrors();
        $frasco->refresh();
        $this->assertCount(2, $frasco->gallery);
        foreach ($frasco->gallery as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Ficha: la principal primero y luego la galería; el decant usa las fotos del frasco
        $this->get("/producto/{$frasco->slug}")->assertInertia(fn (Assert $page) => $page
            ->has('product.gallery', 3)->where('product.gallery.0', '/storage/'.$frasco->image));
        $this->assertSame($frasco->galleryUrls(), $decant->fresh()->galleryUrls());

        // Quitar una foto de la galería: se borra el archivo
        [$caja, $empaque] = $frasco->gallery;
        $frasco->update(['gallery' => [$empaque]]);
        Storage::disk('public')->assertMissing($caja);
        Storage::disk('public')->assertExists($empaque);

        // Una foto que usa otro producto (p. ej., el decant creado con "Crear decant") no se borra
        $decant->update(['image' => $frasco->image]);
        $foto = $frasco->image;
        $frasco->update(['image' => null]);
        Storage::disk('public')->assertExists($foto);
    }

    public function test_favoritos_y_vistos_recientemente(): void
    {
        $ids = Product::active()->orderBy('id')->limit(3)->pluck('id');
        $res = $this->getJson('/api/products?ids='.$ids->implode(',').'&per_page=60')->assertOk();
        $this->assertEqualsCanonicalizing($ids->all(), array_column($res->json('data'), 'id'));
        // Un producto oculto no aparece aunque esté en la lista del cliente
        Product::find($ids[0])->update(['is_active' => false]);
        $this->assertCount(2, $this->getJson('/api/products?ids='.$ids->implode(','))->json('data'));
        $this->assertCount(0, $this->getJson('/api/products?ids=abc')->json('data'));

        $this->get('/favoritos')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Favorites'))
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_imprimir_etiquetas_y_hoja_de_envio(): void
    {
        $decant = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'decant'))->where('stock', '>', 5)->with('product')->first();
        $frasco = ProductVariant::whereHas('product.category', fn ($c) => $c->where('type', 'perfume'))->where('stock', '>', 5)->first();
        $combo = Combo::where('slug', 'combo-arabe-x3')->first();
        $picks = $combo->eligibleProducts()->limit(3)->pluck('id')->all();

        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Rosa Quispe', 'email' => 'rosa@example.com', 'phone' => '987654321', 'document' => '45678912',
            'shipping_zone' => 'provincia', 'department' => 'Cusco', 'city' => 'Cusco', 'district' => 'Wanchaq',
            'address' => 'Agencia Shalom Wanchaq', 'reference' => 'Frente al mercado', 'payment_method' => 'yape', 'notes' => 'Envolver para regalo',
            'items' => [
                ['type' => 'product', 'variant_id' => $decant->id, 'quantity' => 2],
                ['type' => 'product', 'variant_id' => $frasco->id, 'quantity' => 1],
                ['type' => 'combo', 'combo_id' => $combo->id, 'product_ids' => $picks, 'quantity' => 1],
            ],
        ])->assertCreated()->json('code');
        $order = Order::where('code', $code)->first();

        // Etiquetas: 2 del decant + 3 del combo; el frasco no lleva
        $labels = OrderPrint::labels($order);
        $this->assertCount(5, $labels);
        $this->assertSame(2, collect($labels)->where('name', $decant->product->name)->where('ml', $decant->size_ml)->count());

        // Solo administradores
        $this->get(route('orders.labels', $order))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get(route('orders.labels', $order))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('orders.labels', $order))->assertOk()
            ->assertSee('5 decants')->assertSee($decant->product->name)->assertSee('Decant · '.$decant->size_ml.' ml')
            ->assertSee(OrderPrint::today());
        // Tamaño grande y empezar en la etiqueta 4 (hoja ya usada): 3 vacías antes
        $html = $this->get(route('orders.labels', $order).'?tamano=grande&desde=4')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'label label--empty'));
        $this->assertStringContainsString('63.5mm', $html);

        $this->get(route('orders.shipping', $order))->assertOk()
            ->assertSee('Rosa Quispe')->assertSee('45678912')->assertSee('987654321')
            ->assertSee('Agencia Shalom Wanchaq')->assertSee('Frente al mercado')->assertSee('FRÁGIL')
            ->assertSee('Envolver para regalo')->assertSee($combo->name)->assertSee('Pendiente de pago');

        // Botones en el pedido del panel
        $this->get('/admin/pedidos/'.$order->id)->assertOk()->assertSee('Imprimir etiquetas')->assertSee('Hoja de envío');
    }

    public function test_fechas_en_hora_de_peru(): void
    {
        // Pedido hecho a las 9:30 p. m. del 31/12 en Lima (en UTC ya es 1 de enero)
        $this->travelTo(CarbonImmutable::parse('2026-12-31 21:30', 'America/Lima'));
        $variant = ProductVariant::where('stock', '>', 0)->first();
        $code = $this->postJson('/api/orders', [
            'customer_name' => 'Ana Ruiz', 'email' => 'ana@example.com', 'phone' => '987654321',
            'shipping_zone' => 'provincia', 'department' => 'Piura', 'city' => 'Piura', 'district' => 'Castilla',
            'address' => 'Agencia Shalom', 'payment_method' => 'yape',
            'items' => [['type' => 'product', 'variant_id' => $variant->id, 'quantity' => 1]],
        ])->assertCreated()->json('code');
        $order = Order::where('code', $code)->first();
        $this->assertSame('2027-01-01 02:30', $order->created_at->utc()->format('Y-m-d H:i')); // se guarda en UTC

        // El panel lo muestra en hora de Perú
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/admin/pedidos/'.$order->id)->assertOk()->assertSee('31/12/2026 21:30');
        $this->get('/admin/pedidos')->assertOk()->assertSee('31/12/2026 21:30')->assertDontSee('01/01/2027 02:30');

        // Reclamo a esa hora: número del año que termina, fecha de Perú y plazo contado desde el 31/12
        $this->postJson('/api/complaints', $this->hojaDeReclamo())->assertCreated();
        $c = Complaint::latest('id')->first();
        $this->assertSame('000001-2026', $c->number);
        $this->assertSame('31/12/2026 21:30', $c->toPublicArray()['created_at']);
        $this->assertSame(Complaint::addBusinessDays(CarbonImmutable::parse('2026-12-31'), 15)->toDateString(), $c->due_at->toDateString());
        $this->assertSame(15, $c->businessDaysLeft());
        $this->assertFalse($c->isOverdue());
        $this->get('/admin/reclamaciones')->assertOk()->assertSee($c->due_at->format('d/m/Y'))->assertSee('Faltan 15 días hábiles');

        // El día del plazo, a las 11 p. m. de Perú (ya es el día siguiente en UTC), todavía "vence hoy"
        $this->travelTo(CarbonImmutable::parse($c->due_at->toDateString().' 23:00', 'America/Lima'));
        $this->assertSame(0, $c->fresh()->businessDaysLeft());
        $this->assertFalse($c->fresh()->isOverdue());
        $this->travelBack();
    }

    public function test_panel_solo_para_administradores(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $cliente = User::factory()->create(['is_admin' => false]);
        $this->actingAs($cliente)->get('/admin')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/inventario')->assertOk();
        $this->actingAs($admin)->get('/admin/pedidos')->assertOk();
        $this->actingAs($admin)->get('/admin/productos')->assertOk();
    }

    public function test_paginas_de_la_tienda(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home')->has('bestSellers')->has('tienda')
            // Cinta de marcas: sin repetir y en orden alfabético
            ->where('brands', fn ($b) => count($b) > 3 && collect($b)->unique()->count() === count($b) && collect($b)->sort()->values()->all() === collect($b)->all()));
        $this->get('/catalogo')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Catalog')->has('sections', 4));
        $this->get('/catalogo/decants-arabes?gender=mujer')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Category')->where('filters.gender', 'mujer'));
        $this->get('/producto/lattafa-khamrah')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Product')->where('product.slug', 'lattafa-khamrah')->has('twin'));
        $this->get('/promociones')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Promotions'));
        $this->get('/arma-tu-combo/combo-mixto-x4')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Combos')->where('combo.slug', 'combo-mixto-x4')->has('options'));
        $this->get('/checkout')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Checkout'));
        $this->get('/producto/no-existe')->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('NotFound'));
    }

    public function test_fotos_en_supabase_storage(): void
    {
        Storage::fake('public');
        Storage::fake('supabase');
        Storage::disk('public')->put('productos/a.jpg', 'foto-a');
        Storage::disk('public')->put('videos/prep.mp4', 'video');
        Storage::disk('public')->put('livewire-tmp/basura.jpg', 'x');

        // --probar no sube nada
        $this->artisan('tienda:fotos-a-supabase', ['--probar' => true])->assertSuccessful();
        $this->assertFalse(Storage::disk('supabase')->exists('productos/a.jpg'));

        // Copia con las mismas rutas, sin los temporales, y no borra el original
        $this->artisan('tienda:fotos-a-supabase')->assertSuccessful();
        $this->assertSame('foto-a', Storage::disk('supabase')->get('productos/a.jpg'));
        $this->assertTrue(Storage::disk('supabase')->exists('videos/prep.mp4'));
        $this->assertFalse(Storage::disk('supabase')->exists('livewire-tmp/basura.jpg'));
        $this->assertTrue(Storage::disk('public')->exists('productos/a.jpg'));

        // Una segunda vez salta las que ya están
        Storage::disk('supabase')->put('productos/a.jpg', 'ya-estaba');
        $this->artisan('tienda:fotos-a-supabase')->assertSuccessful();
        $this->assertSame('ya-estaba', Storage::disk('supabase')->get('productos/a.jpg'));

        // Con IMAGES_DISK=supabase toda la tienda usa ese disco
        config(['tienda.disco_fotos' => 'supabase']);
        $this->assertSame('supabase', Product::imageDisk());
        $product = Product::whereHas('variants')->first();
        $product->forceFill(['image' => 'productos/a.jpg'])->saveQuietly();
        $this->assertStringContainsString('productos/a.jpg', $product->fresh()->imageUrl());
    }

    public function test_correos_por_brevo(): void
    {
        // En Render gratis Gmail (SMTP) está bloqueado: MAIL_MAILER=brevo usa la API de Brevo por https
        config(['services.brevo.key' => 'clave-de-prueba']);
        $transport = Mail::mailer('brevo')->getSymfonyTransport();
        $this->assertInstanceOf(\Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoApiTransport::class, $transport);
        $this->assertStringContainsString('api.brevo.com', (string) $transport);
    }
}
