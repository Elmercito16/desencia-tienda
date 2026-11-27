<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Supabase publica las tablas del esquema "public" en su API automática (Data API).
 * Laravel no usa esa API, así que activamos RLS sin políticas en todas las tablas:
 * la API pública no ve nada, y Laravel (que entra como dueño de las tablas) sigue funcionando.
 * Solo se ejecuta en PostgreSQL; en SQLite/MySQL no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = DB::select("select tablename from pg_tables where schemaname = 'public'");
        foreach ($tables as $t) {
            DB::statement('alter table public."'.$t->tablename.'" enable row level security');
        }
    }

    public function down(): void
    {
        // Se deja RLS activado: desactivarlo expondría los datos.
    }
};
