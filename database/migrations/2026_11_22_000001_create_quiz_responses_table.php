<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Test "Encuentra tu perfume ideal": cada test que completa un cliente (sin datos personales).
 * Sirve para las estadísticas del panel: qué aromas buscan, para cuándo, qué se recomienda más
 * y cuántos terminan comprando.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_responses', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();     // para registrar lo que hace después (sin exponer el id)
            $table->string('para', 10);                // hombre | mujer | unisex
            $table->string('momento', 10);             // diario | noche | citas | verano
            $table->json('aromas');                    // ['dulce', 'amaderado']
            $table->string('intensidad', 12);          // suave | equilibrado | intenso
            $table->string('formato', 12);             // decant | frasco | cualquiera
            $table->json('recommended');               // ids de los productos recomendados, en orden
            $table->boolean('clicked_add')->default(false);      // añadió alguno al carrito
            $table->boolean('clicked_combo')->default(false);    // fue a armar el combo con los 3
            $table->boolean('clicked_whatsapp')->default(false); // pidió consejo por WhatsApp
            $table->timestamps();
            $table->index('created_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."quiz_responses" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_responses');
    }
};
