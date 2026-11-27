<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Banners con movimiento: efecto de animación de la foto y video de fondo opcional */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->string('animation', 20)->default('flotar')->after('tone');
            $table->string('video')->nullable()->after('image'); // mp4/webm corto, solo para "foto de fondo"
        });
    }

    public function down(): void
    {
        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['animation', 'video']);
        });
    }
};
