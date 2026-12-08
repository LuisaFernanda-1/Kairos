<?php

namespace App\Console\Commands;

use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class ReconciliarCarteras extends Command
{
    protected $signature = 'cartera:reconciliar
        {--apply : Aplica las correcciones en la base de datos. Sin esta opción solo se muestra el resumen sin modificar datos.}';

    protected $description = 'Reconciliación única: alinea el estado de las carteras (clientes y proveedores) y el de sus facturas/compras con saldo_pendiente como fuente de verdad';

    public function handle(): int
    {
        $carteras = collect()
            ->merge(CarteraCliente::with('factura')->get())
            ->merge(CarteraProveedor::with('compra')->get());

        $afectadas = $this->detectarInconsistencias($carteras);

        $this->info('Carteras evaluadas: '.$carteras->count());
        $this->line('Ya consistentes: '.($carteras->count() - $afectadas->count()));
        $this->warn('Requieren corrección: '.$afectadas->count());

        if ($afectadas->isNotEmpty()) {
            $this->table(
                ['ID', 'Tipo', 'Ref', 'Saldo', 'Estado act.', 'Estado obj.', 'Ref act.', 'Ref obj.'],
                $afectadas->map(fn ($f) => [
                    $f['id'],
                    $f['tipo'],
                    $f['ref'],
                    number_format((float) $f['saldo'], 0, ',', '.'),
                    $f['estado_actual'],
                    $f['estado_objetivo'],
                    $f['estado_ref_actual'] ?? '—',
                    $f['estado_ref_objetivo'],
                ])
            );
        }

        if (! $this->option('apply')) {
            $this->line('Modo revisión: NO se modificó ningún dato. Ejecuta con --apply para aplicar las correcciones vía recalcular().');

            return self::SUCCESS;
        }

        if ($afectadas->isEmpty()) {
            $this->info('Nada que corregir.');

            return self::SUCCESS;
        }

        foreach ($carteras as $cartera) {
            $cartera->recalcular();
        }

        $this->info('Corregidas '.$afectadas->count().' cartera(s) mediante recalcular().');

        return self::SUCCESS;
    }

    private function detectarInconsistencias(Collection $carteras): Collection
    {
        $afectadas = collect();

        foreach ($carteras as $cartera) {
            $relacionada = $cartera->factura ?? $cartera->compra;

            $estadoObjetivo = $cartera->saldo_pendiente > 0;
            $estadoRelacionadoObjetivo = $cartera->saldo_pendiente <= 0 ? 1 : 0;

            $carteraCambia = (int) $cartera->estado !== (int) $estadoObjetivo;
            $relacionadaCambia = $relacionada !== null
                && (int) $relacionada->estado !== $estadoRelacionadoObjetivo;

            if ($carteraCambia || $relacionadaCambia) {
                $afectadas->push([
                    'id' => $cartera->id,
                    'tipo' => $cartera instanceof CarteraCliente ? 'cliente' : 'proveedor',
                    'ref' => '#'.($cartera->factura_id ?? $cartera->compra_id),
                    'saldo' => $cartera->saldo_pendiente,
                    'estado_actual' => (int) $cartera->estado ? 1 : 0,
                    'estado_objetivo' => $estadoObjetivo ? 1 : 0,
                    'estado_ref_actual' => $relacionada !== null ? (int) $relacionada->estado : null,
                    'estado_ref_objetivo' => $estadoRelacionadoObjetivo,
                ]);
            }
        }

        return $afectadas;
    }
}
