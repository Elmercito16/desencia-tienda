<?php

use App\Models\Faq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Preguntas frecuentes (se administran en /admin → Sitio web → Preguntas frecuentes) */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('group', 20)->default('decants'); // ver Faq::GROUPS
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // En Supabase, proteger la tabla nueva de la API pública (igual que las demás)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."faqs" enable row level security');
        }

        // Preguntas iniciales
        $now = now();
        DB::table('faqs')->insert(collect(Faq::defaults())->values()->map(fn ($f, $i) => [
            'group' => $f[0], 'question' => $f[1], 'answer' => $f[2],
            'sort_order' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
