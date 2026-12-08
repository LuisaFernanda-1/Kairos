<?php

namespace App\Console\Commands;

use App\Models\CarteraCliente;
use Illuminate\Console\Command;

class RecalcularCarterasClientes extends Command
{
    protected $signature = 'cartera:recalcular-clientes';

    protected $description = 'Sincroniza el estado de las carteras de clientes y de sus facturas con saldo_pendiente como fuente de verdad';

    public function handle(): int
    {
        $carteras = CarteraCliente::with(['abonos', 'factura'])->get();

        $bar = $this->output->createProgressBar($carteras->count());
        $bar->start();

        $resumen = ['Pagado' => 0, 'Parcial' => 0, 'Pendiente' => 0];

        foreach ($carteras as $cartera) {
            $estado = $cartera->recalcular();
            $resumen[$estado]++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Recalculadas '.$carteras->count().' carteras de clientes.');
        $this->line('Resultado -> Pagado: '.$resumen['Pagado']
            .' | Parcial: '.$resumen['Parcial']
            .' | Pendiente: '.$resumen['Pendiente']);

        return self::SUCCESS;
    }
}
