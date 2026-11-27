<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Reseñas de clientes que se muestran en el inicio (se administran en /admin → Sitio web) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');                         // nombre del cliente
            $table->string('city')->nullable();             // "Arequipa"
            $table->string('photo')->nullable();            // foto del cliente (si no hay, se muestran sus iniciales)
            $table->text('comment');                        // lo que dijo
            $table->string('purchase')->nullable();         // qué compró: "Decant Khamrah 10 ml"
            $table->unsignedTinyInteger('rating')->default(5);       // valoración de 1 a 5
            $table->string('rating_icon', 10)->default('perfume');   // perfume = frascos · decant = decants
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // En Supabase, proteger la tabla nueva de la API pública (igual que las demás)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."testimonials" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
