<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fecha en que el cliente pagó (o se le pagó al proveedor), distinta de cuándo se
 * registró en el sistema (created_at). Permite registrar hoy un pago recibido ayer.
 * Los abonos existentes toman la fecha en que se registraron.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abonos', function (Blueprint $table) {
            $table->date('fecha_pago')->nullable()->after('monto');
        });

        DB::table('abonos')->update(['fecha_pago' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('abonos', function (Blueprint $table) {
            $table->dropColumn('fecha_pago');
        });
    }
};
