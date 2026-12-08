<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Número de factura propio en lugar del id autoincremental.
 *
 * MySQL consume un id aunque la transacción que crea la factura falle, lo que deja
 * huecos en la numeración. El consecutivo se incrementa dentro de la misma
 * transacción: si la factura no se guarda, el número tampoco se consume.
 *
 * Las facturas existentes conservan su número actual (numero = id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->unsignedBigInteger('numero')->nullable()->unique()->after('id');
        });

        DB::table('facturas')->update(['numero' => DB::raw('id')]);

        Schema::create('consecutivos', function (Blueprint $table) {
            $table->string('clave', 30)->primary();
            $table->unsignedBigInteger('ultimo')->default(0);
            $table->timestamps();
        });

        DB::table('consecutivos')->insert([
            'clave' => 'factura',
            'ultimo' => (int) DB::table('facturas')->max('numero'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('consecutivos');

        Schema::table('facturas', function (Blueprint $table) {
            $table->dropUnique(['numero']);
            $table->dropColumn('numero');
        });
    }
};
