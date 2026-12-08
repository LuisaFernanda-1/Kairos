<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Días de crédito de cada cliente: la factura a crédito vence en fecha + plazo.
 * Los clientes existentes quedan con 30 días, el plazo que se usaba para todos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->unsignedSmallInteger('plazo_credito_dias')->default(30)->after('municipio');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn('plazo_credito_dias');
        });
    }
};
