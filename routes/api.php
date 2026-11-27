<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ComboController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\StockAlertController;
use Illuminate\Support\Facades\Route;

Route::get('/settings', [CatalogController::class, 'settings']);
Route::get('/categories', [CatalogController::class, 'categories']);
Route::get('/categories/{slug}', [CatalogController::class, 'category']);
Route::get('/products', [CatalogController::class, 'products']);
Route::get('/products/{slug}', [CatalogController::class, 'product']);
Route::get('/promotions', [CatalogController::class, 'promotions']);

Route::get('/combos', [ComboController::class, 'index']);
Route::get('/combos/{slug}', [ComboController::class, 'show']);

// Límite de peticiones por minuto: evita probar cupones a la fuerza
Route::post('/cart/quote', [CartController::class, 'quote'])->middleware('throttle:60,1');
Route::post('/cart/suggestions', [CartController::class, 'suggestions'])->middleware('throttle:60,1');
Route::post('/coupons/validate', [CartController::class, 'coupon'])->middleware('throttle:15,1');

Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');

// Test "Encuentra tu perfume ideal"
Route::post('/quiz', [QuizController::class, 'store'])->middleware('throttle:20,1');
Route::post('/quiz/{token}/event', [QuizController::class, 'event'])->where('token', '[A-Za-z0-9]{32}')->middleware('throttle:30,1');

// "Avísame cuando llegue" (productos agotados)
Route::post('/stock-alerts', [StockAlertController::class, 'store'])->middleware('throttle:6,1');
Route::get('/orders/{code}', [OrderController::class, 'show']);

// Libro de Reclamaciones virtual (límite para evitar envíos masivos)
Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('throttle:5,1');
