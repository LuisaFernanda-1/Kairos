<?php

namespace App\Console\Commands;

use App\Models\Factura;
use Illuminate\Console\Command;

class AuditarFacturasPagadasSinAbono extends Command
{
    protected $signature = 'facturas:auditar-pagadas-sin-abono';

    protected $description = 'Lista facturas marcadas como Pagado sin abonos que sustenten el saldo en 0 (auditoría, no modifica datos)';

    public function handle(): int
    {
        $facturas = Factura::with(['carteraCliente', 'cliente'])->where('estado', 1)->get();

        $sospechosas = $facturas->filter(function ($f) {
            // Sin cartera asociada -> caso a revisar
            if (! $f->carteraCliente) {
                return true;
            }
            // Con cartera pero sin abonos que sustenten el saldo en 0
            if ($f->carteraCliente->totalAbonado() < $f->carteraCliente->monto_total) {
                return true;
            }

            return false;
        });

        if ($sospechosas->count() === 0) {
            $this->info('No se encontraron facturas pagadas sin abonos suficientes.');

            return self::SUCCESS;
        }

        $this->warn('Facturas pagadas sin abonos suficientes ('.$sospechosas->count().'):');

        $this->table(
            ['ID', 'Cliente', 'Total', 'Abonado', 'Saldo'],
            $sospechosas->map(function ($f) {
                if (! $f->carteraCliente) {
                    return [$f->id, $f->cliente->nombre ?? 'N/A', 'Sin cartera', 'Sin cartera', 'Sin cartera'];
                }

                return [
                    $f->id,
                    $f->cliente->nombre ?? 'N/A',
                    '$'.number_format($f->carteraCliente->monto_total, 0, ',', '.'),
                    '$'.number_format($f->carteraCliente->totalAbonado(), 0, ',', '.'),
                    '$'.number_format($f->carteraCliente->saldo_pendiente, 0, ',', '.'),
                ];
            })->values()
        );

        $this->warn('Para revertir un pago erróneo anule el abono desde Cartera de Clientes. NO se modificaron datos.');

        return self::SUCCESS;
    }
}
