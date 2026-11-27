<?php

use App\Http\Controllers\Admin\OrderPrintController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StoreController;
use App\Models\StockAlert;
use Illuminate\Support\Facades\Route;

// Tienda (páginas React con Inertia). El panel está en /admin (Filament).
Route::controller(StoreController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/catalogo', 'catalog')->name('catalog');
    Route::get('/preguntas-frecuentes', 'faq')->name('faq');
    Route::get('/encuentra-tu-perfume', 'quiz')->name('quiz');
    Route::get('/favoritos', 'favorites')->name('favorites');
    // Libro de Reclamaciones y páginas legales
    Route::get('/libro-de-reclamaciones', 'complaintForm')->name('complaints.create');
    Route::get('/libro-de-reclamaciones/{token}', 'complaint')->where('token', '[A-Za-z0-9]{32}')->name('complaints.show');
    Route::get('/politica-de-privacidad', 'legal')->defaults('page', 'privacidad')->name('legal.privacy');
    Route::get('/terminos-y-condiciones', 'legal')->defaults('page', 'terminos')->name('legal.terms');
    Route::get('/catalogo/{slug}', 'category')->name('category');
    Route::get('/producto/{slug}', 'product')->name('product');
    Route::get('/promociones', 'promotions')->name('promotions');
    Route::get('/arma-tu-combo/{slug?}', 'combos')->name('combos');
    Route::get('/checkout', 'checkout')->name('checkout');
    Route::get('/pedido/{code}', 'order')->name('order');
});

// Para Google: mapa del sitio e instrucciones para buscadores
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Panel → Pedido → imprimir etiquetas de los decants y hoja de envío para Shalom
Route::get('/admin/pedidos/{order}/etiquetas', [OrderPrintController::class, 'labels'])->name('orders.labels');
Route::get('/admin/pedidos/{order}/hoja-de-envio', [OrderPrintController::class, 'shipping'])->name('orders.shipping');

// Panel → "Avísame cuando llegue" → botón WhatsApp: marca al cliente como avisado y abre el chat
Route::get('/admin/avisos-de-stock/{alert}/whatsapp', function (StockAlert $alert) {
    if (! auth()->check()) {
        return redirect('/admin/login');
    }
    abort_unless(auth()->user()->is_admin, 403);

    $alert->update(['notified_at' => $alert->notified_at ?? now()]);

    return redirect()->away($alert->whatsappUrl());
})->name('stock-alerts.whatsapp');
