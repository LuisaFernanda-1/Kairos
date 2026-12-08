<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->boolean('anulada')->default(false)->after('estado');
            $table->timestamp('fecha_anulacion')->nullable()->after('anulada');
            $table->string('motivo_anulacion')->nullable()->after('fecha_anulacion');
        });

        Schema::table('cartera_proveedores', function (Blueprint $table) {
            $table->boolean('anulada')->default(false)->after('fecha_vencimiento');
        });
    }

    public function down(): void
    {
        Schema::table('cartera_proveedores', function (Blueprint $table) {
            $table->dropColumn('anulada');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn(['motivo_anulacion', 'fecha_anulacion', 'anulada']);
        });
    }
};
