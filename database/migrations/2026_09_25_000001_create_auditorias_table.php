<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bitácora de auditoría: una sola tabla polimórfica para todos los módulos.
     * Los registros son inmutables (solo se insertan), por eso no hay updated_at.
     */
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();

            // Quién. Se guarda también el nombre para conservarlo si el usuario se elimina.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario_nombre')->nullable();

            // Qué: creado, actualizado, eliminado, login, logout, login_fallido.
            $table->string('evento', 30);

            // Sobre qué registro (nulo en eventos de sesión).
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();

            // Detalle del cambio: solo los campos modificados.
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();

            // Desde dónde.
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('url', 500)->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('evento');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};
