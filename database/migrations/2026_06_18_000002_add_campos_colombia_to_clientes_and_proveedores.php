<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('tipo_persona', 20)->default('Natural')->after('nombre');
            $table->string('regimen_tributario', 50)->default('No responsable de IVA')->after('tipo_persona');
            $table->string('municipio', 100)->nullable()->after('direccion');
        });

        Schema::table('proveedores', function (Blueprint $table) {
            $table->string('tipo_persona', 20)->default('Jurídica')->after('nombre');
            $table->string('regimen_tributario', 50)->default('Responsable de IVA')->after('tipo_persona');
            $table->string('municipio', 100)->nullable()->after('direccion');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['tipo_persona', 'regimen_tributario', 'municipio']);
        });

        Schema::table('proveedores', function (Blueprint $table) {
            $table->dropColumn(['tipo_persona', 'regimen_tributario', 'municipio']);
        });
    }
};
