<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cartera_clientes', function (Blueprint $table) {
            $table->decimal('monto_total', 10, 2)->default(0)->after('factura_id');
            $table->date('fecha_vencimiento')->nullable()->after('saldo_pendiente');
        });

        Schema::table('cartera_proveedores', function (Blueprint $table) {
            $table->decimal('monto_total', 10, 2)->default(0)->after('compra_id');
            $table->date('fecha_vencimiento')->nullable()->after('saldo_pendiente');
        });
    }

    public function down(): void
    {
        Schema::table('cartera_clientes', function (Blueprint $table) {
            $table->dropColumn(['monto_total', 'fecha_vencimiento']);
        });
        Schema::table('cartera_proveedores', function (Blueprint $table) {
            $table->dropColumn(['monto_total', 'fecha_vencimiento']);
        });
    }
};
