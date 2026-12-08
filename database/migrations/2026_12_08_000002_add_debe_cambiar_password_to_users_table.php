<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Obliga a cambiar la contraseña en el siguiente ingreso. Se activa al crear un usuario
 * o cuando un administrador le asigna una contraseña nueva a otra persona.
 *
 * Todos los usuarios existentes quedan marcados una sola vez: versiones anteriores
 * publicaron contraseñas iniciales por defecto y no hay forma de saber quién sigue
 * usándolas. Cada uno la cambia en su próximo ingreso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('debe_cambiar_password')->default(false)->after('password');
        });

        DB::table('users')->update(['debe_cambiar_password' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('debe_cambiar_password');
        });
    }
};
