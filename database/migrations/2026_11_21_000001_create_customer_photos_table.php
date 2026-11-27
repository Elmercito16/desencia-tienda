<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Galería "Nuestros clientes" del inicio: fotos de clientes con su compra */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_photos', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('caption', 80)->nullable(); // opcional: "María · Arequipa"
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."customer_photos" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_photos');
    }
};
