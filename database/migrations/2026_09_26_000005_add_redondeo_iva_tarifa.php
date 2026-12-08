<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * IVA exacto por línea (App\Support\Iva):
 * - facturas.redondeo / compras.redondeo: ajuste al peso para que el total siga siendo el precio anunciado.
 * - facturas.iva_tarifa: tarifa con la que se emitió cada factura (las existentes: 19).
 * - facturas.total pasa a DECIMAL(12,2), igual que subtotal e iva.
 *
 * No recalcula nada: toma una foto de todos los montos antes y después y aborta si cambia un peso.
 */
return new class extends Migration
{
    public function up(): void
    {
        $antes = $this->foto();

        Schema::table('facturas', function (Blueprint $table) {
            $table->decimal('total', 12, 2)->change();
            $table->decimal('iva_tarifa', 5, 2)->nullable()->after('iva');
            $table->decimal('redondeo', 12, 2)->default(0)->after('iva_tarifa');
        });

        Schema::table('compras', function (Blueprint $table) {
            $table->decimal('redondeo', 12, 2)->default(0)->after('iva_total');
        });

        DB::table('facturas')->update(['iva_tarifa' => 19]);

        if ($this->foto() !== $antes) {
            throw new RuntimeException('La migración alteró montos existentes. Restaure el respaldo antes de continuar.');
        }
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('redondeo');
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn(['iva_tarifa', 'redondeo']);
            $table->decimal('total', 10, 2)->change();
        });
    }

    /** Todos los montos de facturas, compras y sus líneas, como texto con 2 decimales. */
    private function foto(): string
    {
        $tablas = [
            'facturas' => ['subtotal', 'iva', 'total'],
            'detalle_facturas' => ['subtotal', 'base_gravable', 'iva_linea'],
            'compras' => ['total_compra', 'subtotal_base', 'iva_total'],
            'detalle_compras' => ['subtotal', 'base_gravable', 'iva_linea'],
        ];

        $foto = [];
        foreach ($tablas as $tabla => $columnas) {
            foreach (DB::table($tabla)->orderBy('id')->get(array_merge(['id'], $columnas)) as $fila) {
                foreach ($columnas as $c) {
                    $foto[] = $tabla.'#'.$fila->id.'.'.$c.'='.($fila->{$c} === null ? 'null' : number_format((float) $fila->{$c}, 2, '.', ''));
                }
            }
        }

        return implode('|', $foto);
    }
};
