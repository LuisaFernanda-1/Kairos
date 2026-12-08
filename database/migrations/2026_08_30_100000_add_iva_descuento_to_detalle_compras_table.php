<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->enum('descuento_tipo', ['porcentaje', 'fijo'])->nullable()->after('precio_unitario');
            $table->decimal('descuento_valor', 10, 2)->nullable()->after('descuento_tipo');
            $table->decimal('iva_tasa', 5, 2)->default(0.19)->after('subtotal');
            $table->decimal('base_gravable', 10, 2)->nullable()->after('iva_tasa');
            $table->decimal('iva_linea', 10, 2)->nullable()->after('base_gravable');
        });
    }

    public function down()
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->dropColumn(['iva_linea', 'base_gravable', 'iva_tasa', 'descuento_valor', 'descuento_tipo']);
        });
    }
};
