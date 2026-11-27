<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Banners del carrusel de la página de inicio (se administran en /admin → Sitio web) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('kicker')->nullable();        // texto pequeño dorado: "PERFUMES ÁRABES"
            $table->string('title');                     // "Intensos, dulces"
            $table->string('title_accent')->nullable();  // segunda línea en cursiva dorada
            $table->string('text', 300)->nullable();
            $table->string('button_label')->nullable();
            $table->string('button_link')->nullable();
            $table->string('image')->nullable();
            $table->string('layout', 20)->default('producto'); // producto = foto a la derecha · fondo = foto de fondo completa
            $table->string('tone', 20)->default('oud');        // color de fondo cuando la foto va a la derecha
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // En Supabase, proteger la tabla nueva de la API pública (igual que las demás)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."banners" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
