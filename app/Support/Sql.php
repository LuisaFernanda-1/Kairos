<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Expresiones SQL que cambian entre motores. Producción usa MySQL y las pruebas SQLite:
 * todo lo que no sea SQL estándar pasa por aquí.
 */
class Sql
{
    /** Año y mes de una columna de fecha como texto 'YYYY-MM'. */
    public static function anioMes(string $columna): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$columna})",
            'pgsql' => "to_char({$columna}, 'YYYY-MM')",
            default => "DATE_FORMAT({$columna}, '%Y-%m')",
        };
    }
}
