<?php

use App\Services\Families;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Familia olfativa elegida con botones en el panel (dulce, amaderado, fresco…) para el filtro de la tienda.
 * Los productos que ya existen se clasifican solos según su texto de familia ("Ámbar dulce" → dulce, oriental).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('family_groups')->nullable()->after('family');
        });

        foreach (DB::table('products')->select('id', 'family')->get() as $p) {
            $groups = Families::groupsOf($p->family);
            if ($groups) {
                DB::table('products')->where('id', $p->id)->update(['family_groups' => json_encode($groups)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('family_groups');
        });
    }
};
