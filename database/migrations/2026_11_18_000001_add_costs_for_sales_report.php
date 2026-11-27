<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Costos para el reporte de ventas (ganancia aproximada):
 * - product_variants.cost: lo que te cuesta cada tamaño (se completa en el panel, es opcional)
 * - order_items.unit_cost: el costo al momento de la venta (así el historial no cambia si luego cambias el costo)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('cost', 10, 2)->nullable()->after('sale_price');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 10, 2)->nullable()->after('unit_price');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('cost'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
    }
};
