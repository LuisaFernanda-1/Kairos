<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_facturas', function (Blueprint $table) {
            $table->decimal('base_gravable', 10, 2)->nullable()->after('subtotal');
            $table->decimal('iva_linea', 10, 2)->nullable()->after('base_gravable');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_facturas', function (Blueprint $table) {
            $table->dropColumn(['base_gravable', 'iva_linea']);
        });
    }
};
