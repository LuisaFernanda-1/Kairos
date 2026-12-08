<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('facturas', function (Blueprint $table) {
            $table->unsignedBigInteger('vendedor_id')->nullable()->after('cliente_id');
            $table->text('observaciones')->nullable()->after('estado');

            $table->foreign('vendedor_id')->references('id')->on('vendedores')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn(['vendedor_id', 'observaciones']);
        });
        Schema::enableForeignKeyConstraints();
    }
};
