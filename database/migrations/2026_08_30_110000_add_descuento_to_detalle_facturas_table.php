<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_facturas', function (Blueprint $table) {
            $table->enum('descuento_tipo', ['porcentaje', 'fijo'])->nullable()->after('precio_unitario');
            $table->decimal('descuento_valor', 10, 2)->nullable()->after('descuento_tipo');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_facturas', function (Blueprint $table) {
            $table->dropColumn(['descuento_tipo', 'descuento_valor']);
        });
    }
};
