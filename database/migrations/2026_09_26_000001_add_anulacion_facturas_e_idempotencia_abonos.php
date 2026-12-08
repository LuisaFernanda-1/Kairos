<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Las facturas dejan de eliminarse: se anulan (mismos campos que compras).
 * - Los abonos guardan una clave única por envío para que un doble clic o un
 *   reenvío del formulario no registre el mismo pago dos veces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->boolean('anulada')->default(false)->after('estado');
            $table->timestamp('fecha_anulacion')->nullable()->after('anulada');
            $table->string('motivo_anulacion')->nullable()->after('fecha_anulacion');
            $table->foreignId('anulada_por')->nullable()->after('motivo_anulacion')->constrained('users')->nullOnDelete();
        });

        Schema::table('cartera_clientes', function (Blueprint $table) {
            $table->boolean('anulada')->default(false)->after('fecha_vencimiento');
        });

        Schema::table('abonos', function (Blueprint $table) {
            $table->string('clave_envio', 64)->nullable()->unique()->after('observacion');
        });
    }

    public function down(): void
    {
        Schema::table('abonos', function (Blueprint $table) {
            $table->dropUnique(['clave_envio']);
            $table->dropColumn('clave_envio');
        });

        Schema::table('cartera_clientes', function (Blueprint $table) {
            $table->dropColumn('anulada');
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anulada_por');
            $table->dropColumn(['anulada', 'fecha_anulacion', 'motivo_anulacion']);
        });
    }
};
