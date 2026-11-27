<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Crea (o convierte en) administrador del panel:  php artisan tienda:admin tu@correo.com
Artisan::command('tienda:admin {email} {--name=Administrador}', function (string $email) {
    $user = User::firstOrNew(['email' => $email]);
    if (! $user->exists) {
        $user->name = $this->option('name');
        $user->password = $this->secret('Contraseña para el panel (mínimo 8 caracteres)');
        if (strlen((string) $user->password) < 8) {
            return $this->error('La contraseña debe tener al menos 8 caracteres.');
        }
    }
    $user->is_admin = true;
    $user->save();
    $this->info("Listo: {$email} ya puede entrar a /admin");
})->purpose("Crea un administrador del panel de D'esencia");

// Vuelve a activar RLS en todas las tablas (úsalo si agregas tablas nuevas en Supabase)
Artisan::command('tienda:supabase-rls', function () {
    if (\Illuminate\Support\Facades\DB::getDriverName() !== 'pgsql') {
        return $this->warn('La base de datos no es PostgreSQL/Supabase.');
    }
    $tables = \Illuminate\Support\Facades\DB::select("select tablename from pg_tables where schemaname = 'public'");
    foreach ($tables as $t) {
        \Illuminate\Support\Facades\DB::statement('alter table public."'.$t->tablename.'" enable row level security');
    }
    $this->info('RLS activado en '.count($tables).' tablas.');
})->purpose('Protege las tablas de la API pública de Supabase');
