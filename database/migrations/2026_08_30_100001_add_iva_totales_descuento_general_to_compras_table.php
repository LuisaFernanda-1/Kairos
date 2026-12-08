<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->enum('descuento_general_tipo', ['porcentaje', 'fijo'])->nullable()->after('total_compra');
            $table->decimal('descuento_general_valor', 10, 2)->nullable()->after('descuento_general_tipo');
            $table->decimal('subtotal_base', 10, 2)->nullable()->after('descuento_general_valor');
            $table->decimal('iva_total', 10, 2)->nullable()->after('subtotal_base');
        });
    }

    public function down()
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn(['iva_total', 'subtotal_base', 'descuento_general_valor', 'descuento_general_tipo']);
        });
    }
};
