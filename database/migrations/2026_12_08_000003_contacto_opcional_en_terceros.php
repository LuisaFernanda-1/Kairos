<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teléfono, dirección y correo son opcionales en los formularios (validación 'nullable'),
 * pero las columnas eran NOT NULL: guardar un tercero sin teléfono fallaba con un error
 * genérico. Solo se relaja la restricción; los datos existentes no cambian.
 */
return new class extends Migration
{
    private const COLUMNAS = [
        'clientes' => ['telefono', 'direccion', 'correo_electronico'],
        'proveedores' => ['telefono', 'direccion', 'correo_electronico'],
        'vendedores' => ['telefono', 'correo_electronico'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNAS as $tabla => $columnas) {
            Schema::table($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $columna) {
                    $table->string($columna)->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        // No se vuelve a NOT NULL: los registros guardados sin estos datos lo impedirían.
    }
};
