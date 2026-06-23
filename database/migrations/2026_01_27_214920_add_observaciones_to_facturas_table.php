<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('facturas', function (Blueprint $table) {
            // Agregar columna vendedor_id si no existe
            if (!Schema::hasColumn('facturas', 'vendedor_id')) {
                $table->unsignedBigInteger('vendedor_id')->nullable()->after('cliente_id');
                $table->foreign('vendedor_id')->references('id')->on('vendedores')->onDelete('set null');
            }
            
            // Agregar columna observaciones si no existe
            if (!Schema::hasColumn('facturas', 'observaciones')) {
                $table->text('observaciones')->nullable()->after('total');
            }
        });
    }

    public function down()
    {
        Schema::table('facturas', function (Blueprint $table) {
            if (Schema::hasColumn('facturas', 'vendedor_id')) {
                $table->dropForeign(['vendedor_id']);
                $table->dropColumn('vendedor_id');
            }
            
            if (Schema::hasColumn('facturas', 'observaciones')) {
                $table->dropColumn('observaciones');
            }
        });
    }
};