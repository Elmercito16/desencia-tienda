<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ajustes de la tienda que se editan desde el panel (por ejemplo, los descuentos del combo libre) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // En Supabase, proteger la tabla nueva de la API pública (igual que las demás)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."settings" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
