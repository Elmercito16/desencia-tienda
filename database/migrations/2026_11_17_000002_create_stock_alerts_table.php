<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** "Avísame cuando llegue": clientes que esperan un tamaño agotado */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80)->nullable();
            $table->string('phone', 20);        // celular de 9 dígitos
            $table->timestamp('notified_at')->nullable(); // cuándo se le avisó por WhatsApp
            $table->timestamps();
            $table->index(['product_variant_id', 'notified_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."stock_alerts" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
