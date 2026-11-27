<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Libro de Reclamaciones virtual (Código de Protección y Defensa del Consumidor y su reglamento).
 * Las hojas no se editan ni se borran: solo se registra la respuesta del proveedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();         // correlativo: 000001-2026
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('token', 40)->unique();          // enlace privado de la constancia
            $table->string('type', 10);                      // reclamo | queja

            // 1. Consumidor
            $table->string('name');
            $table->string('document_type', 12);
            $table->string('document_number', 20);
            $table->string('address');
            $table->string('phone', 20);
            $table->string('email');
            $table->boolean('is_minor')->default(false);
            $table->string('guardian_name')->nullable();     // padre, madre o apoderado si es menor de edad

            // 2. Bien contratado
            $table->string('item_type', 10);                 // producto | servicio
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('order_code', 20)->nullable();
            $table->string('item_description', 500);

            // 3. Detalle
            $table->text('detail');
            $table->text('request');                         // pedido del consumidor
            $table->string('response_channel', 10)->default('correo'); // correo | domicilio

            // Atención del proveedor
            $table->string('status', 12)->default('pendiente'); // pendiente | en_proceso | respondido
            $table->date('due_at');                          // vence a los 15 días hábiles
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('copy_sent_at')->nullable();   // copia enviada al correo del consumidor
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['year', 'sequence']);
            $table->index(['status', 'due_at']);
        });

        // En Supabase, proteger la tabla nueva de la API pública (igual que las demás)
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table public."complaints" enable row level security');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
