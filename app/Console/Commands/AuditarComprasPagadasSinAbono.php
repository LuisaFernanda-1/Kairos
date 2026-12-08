<?php

namespace App\Console\Commands;

use App\Models\Compra;
use Illuminate\Console\Command;

class AuditarComprasPagadasSinAbono extends Command
{
    protected $signature = 'compras:auditar-pagadas-sin-abono';

    protected $description = 'Lista compras marcadas como Pagado sin abonos que sustenten el saldo en 0 (auditoría, no modifica datos)';

    public function handle(): int
    {
        $compras = Compra::with(['carteraProveedor', 'proveedor'])->where('estado', 1)->get();

        $sospechosas = $compras->filter(function ($c) {
            // Sin cartera asociada -> caso a revisar (debe aparecer en el listado)
            if (! $c->carteraProveedor) {
                return true;
            }
            // Con cartera pero sin abonos que sustenten el saldo en 0
            if ($c->carteraProveedor->totalAbonado() < $c->carteraProveedor->monto_total) {
                return true;
            }

            return false;
        });

        if ($sospechosas->count() === 0) {
            $this->info('No se encontraron compras pagadas sin abonos suficientes.');

            return self::SUCCESS;
        }

        $this->warn('Compras pagadas sin abonos suficientes ('.$sospechosas->count().'):');

        $this->table(
            ['ID', 'Proveedor', 'Total', 'Abonado', 'Saldo'],
            $sospechosas->map(function ($c) {
                if (! $c->carteraProveedor) {
                    return [$c->id, $c->proveedor->nombre ?? 'N/A', 'Sin cartera', 'Sin cartera', 'Sin cartera'];
                }

                return [
                    $c->id,
                    $c->proveedor->nombre ?? 'N/A',
                    '$'.number_format($c->carteraProveedor->monto_total, 0, ',', '.'),
                    '$'.number_format($c->carteraProveedor->totalAbonado(), 0, ',', '.'),
                    '$'.number_format($c->carteraProveedor->saldo_pendiente, 0, ',', '.'),
                ];
            })->values()
        );

        $this->warn('Para revertir un pago erróneo anule el abono desde Cartera de Proveedores. NO se modificaron datos.');

        return self::SUCCESS;
    }
}
