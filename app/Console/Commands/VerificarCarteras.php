<?php

namespace App\Console\Commands;

use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Compra;
use App\Models\Factura;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class VerificarCarteras extends Command
{
    protected $signature = 'cartera:verificar';

    protected $description = 'Lista datos inconsistentes entre facturas, compras, carteras y abonos (solo lectura, no modifica datos)';

    /** Tolerancia para comparar montos decimales. */
    private const EPSILON = 0.005;

    public function handle(): int
    {
        // Suma de abonos activos por cartera: [tipo][id] => total.
        $abonado = Abono::where('anulado', false)
            ->selectRaw('carterable_type, carterable_id, SUM(monto) as total')
            ->groupBy('carterable_type', 'carterable_id')
            ->get()
            ->groupBy('carterable_type')
            ->map(fn ($filas) => $filas->pluck('total', 'carterable_id'));

        $resumen = [
            'Facturas con estado distinto al saldo' => $this->facturasEstadoIncoherente(),
            'Compras con estado distinto al saldo' => $this->comprasEstadoIncoherente(),
            'Facturas sin cartera' => $this->facturasSinCartera(),
            'Compras sin cartera' => $this->comprasSinCartera(),
            'Carteras de clientes con saldo descuadrado' => $this->saldosDescuadrados(
                CarteraCliente::with('factura')->where('anulada', false)->get(),
                $abonado->get(CarteraCliente::class, collect()),
                fn ($c) => $c->factura?->fecha,
                'Factura',
                'factura_id'
            ),
            'Carteras de proveedores con saldo descuadrado' => $this->saldosDescuadrados(
                CarteraProveedor::with('compra')->where('anulada', false)->get(),
                $abonado->get(CarteraProveedor::class, collect()),
                fn ($c) => $c->compra?->fecha_compra,
                'Compra',
                'compra_id'
            ),
            'Abonos sin cartera' => $this->abonosHuerfanos(),
            'Facturas con total distinto a sus líneas' => $this->totalesDescuadrados(
                Factura::with('detallesFactura')->get(), 'detallesFactura', 'total', 'Factura'
            ),
            'Compras con total distinto a sus líneas' => $this->totalesDescuadrados(
                Compra::with('detallesCompra')->get(), 'detallesCompra', 'total_compra', 'Compra'
            ),
        ];

        $this->newLine();
        $this->info('Resumen');
        $this->table(['Verificación', 'Casos'], collect($resumen)->map(fn ($n, $k) => [$k, $n])->values());

        $total = array_sum($resumen);
        $total === 0
            ? $this->info('No se encontraron inconsistencias.')
            : $this->warn("Se encontraron {$total} casos a revisar.");

        $this->line('Solo lectura: NO se modificó ningún dato.');

        return self::SUCCESS;
    }

    private function facturasEstadoIncoherente(): int
    {
        // estado: 1 = pagada, 0 = pendiente.
        $filas = Factura::with('carteraCliente')->has('carteraCliente')->where('anulada', false)->get()
            ->filter(fn ($f) => $this->estadoIncoherente((int) $f->estado, (float) $f->carteraCliente->saldo_pendiente))
            ->map(fn ($f) => [
                $f->id,
                $f->carteraCliente->id,
                $this->textoEstado((int) $f->estado),
                $this->dinero($f->carteraCliente->saldo_pendiente),
                $this->textoEstado($f->carteraCliente->saldo_pendiente > 0 ? 0 : 1),
            ]);

        return $this->mostrar('Facturas con estado distinto al saldo de su cartera',
            ['Factura', 'Cartera', 'Estado actual', 'Saldo', 'Estado esperado'], $filas);
    }

    private function comprasEstadoIncoherente(): int
    {
        // Las anuladas dejan su cartera en saldo 0 sin haberse pagado: no aplican.
        $filas = Compra::with('carteraProveedor')->has('carteraProveedor')->where('anulada', false)->get()
            ->filter(fn ($c) => $this->estadoIncoherente((int) $c->estado, (float) $c->carteraProveedor->saldo_pendiente))
            ->map(fn ($c) => [
                $c->id,
                $c->carteraProveedor->id,
                $this->textoEstado((int) $c->estado),
                $this->dinero($c->carteraProveedor->saldo_pendiente),
                $this->textoEstado($c->carteraProveedor->saldo_pendiente > 0 ? 0 : 1),
            ]);

        return $this->mostrar('Compras con estado distinto al saldo de su cartera (sin anuladas)',
            ['Compra', 'Cartera', 'Estado actual', 'Saldo', 'Estado esperado'], $filas);
    }

    private function facturasSinCartera(): int
    {
        $filas = Factura::doesntHave('carteraCliente')->get()
            ->map(fn ($f) => [$f->id, optional($f->fecha)->format('Y-m-d'), $this->dinero($f->total), $this->textoEstado((int) $f->estado)]);

        return $this->mostrar('Facturas sin cartera asociada', ['Factura', 'Fecha', 'Total', 'Estado'], $filas);
    }

    private function comprasSinCartera(): int
    {
        $filas = Compra::doesntHave('carteraProveedor')->get()
            ->map(fn ($c) => [
                $c->id,
                $c->fecha_compra ? \Carbon\Carbon::parse($c->fecha_compra)->format('Y-m-d') : '—',
                $this->dinero($c->total_compra),
                $this->textoEstado((int) $c->estado),
                $c->anulada ? 'Sí' : 'No',
            ]);

        return $this->mostrar('Compras sin cartera asociada', ['Compra', 'Fecha', 'Total', 'Estado', 'Anulada'], $filas);
    }

    /**
     * saldo_pendiente debe ser monto_total − abonos activos. Excepción: las operaciones
     * de contado se registran con saldo 0 y sin abonos; se reconocen porque su
     * vencimiento es el mismo día del documento (a crédito es +30 días).
     */
    private function saldosDescuadrados(Collection $carteras, Collection $abonado, callable $fechaDocumento, string $etiquetaRef, string $campoRef): int
    {
        $filas = $carteras
            ->map(function ($c) use ($abonado, $fechaDocumento) {
                $abonos = (float) ($abonado[$c->id] ?? 0);
                $saldo = (float) $c->saldo_pendiente;

                $fecha = $fechaDocumento($c);
                $esContado = $abonos == 0 && abs($saldo) < self::EPSILON && $fecha && $c->fecha_vencimiento
                    && \Carbon\Carbon::parse($fecha)->isSameDay($c->fecha_vencimiento);

                return [
                    'cartera' => $c,
                    'abonos' => $abonos,
                    'esperado' => $esContado ? 0.0 : (float) $c->monto_total - $abonos,
                ];
            })
            ->filter(fn ($x) => abs((float) $x['cartera']->saldo_pendiente - $x['esperado']) >= self::EPSILON)
            ->map(fn ($x) => [
                $x['cartera']->id,
                $x['cartera']->{$campoRef},
                $this->dinero($x['cartera']->monto_total),
                $this->dinero($x['abonos']),
                $this->dinero($x['cartera']->saldo_pendiente),
                $this->dinero($x['esperado']),
            ]);

        $titulo = $etiquetaRef === 'Factura' ? 'Carteras de clientes (sin anuladas)' : 'Carteras de proveedores (sin anuladas)';

        return $this->mostrar("{$titulo} con saldo distinto a total − abonos activos",
            ['Cartera', $etiquetaRef, 'Total', 'Abonos activos', 'Saldo actual', 'Saldo esperado'], $filas);
    }

    private function abonosHuerfanos(): int
    {
        $existentes = [
            CarteraCliente::class => CarteraCliente::pluck('id')->flip(),
            CarteraProveedor::class => CarteraProveedor::pluck('id')->flip(),
        ];

        $filas = Abono::orderBy('id')->get()
            ->filter(fn ($a) => ! isset($existentes[$a->carterable_type])
                || ! $existentes[$a->carterable_type]->has($a->carterable_id))
            ->map(fn ($a) => [
                $a->id,
                class_basename($a->carterable_type),
                $a->carterable_id,
                $this->dinero($a->monto),
                $a->anulado ? 'Sí' : 'No',
                optional($a->created_at)->format('Y-m-d'),
            ]);

        return $this->mostrar('Abonos cuya cartera no existe',
            ['Abono', 'Tipo cartera', 'Cartera', 'Monto', 'Anulado', 'Fecha'], $filas);
    }

    /**
     * El total guardado debe ser la suma de los totales netos de sus líneas (totalNeto(),
     * que entiende los dos significados de `subtotal`). Tolerancia de 1 centavo por línea
     * por el redondeo de las facturas antiguas, que calculaban el IVA en la cabecera.
     */
    private function totalesDescuadrados(Collection $documentos, string $relacion, string $campoTotal, string $etiqueta): int
    {
        $filas = $documentos
            ->map(fn ($d) => [
                'doc' => $d,
                'lineas' => $d->{$relacion}->count(),
                'suma' => round($d->{$relacion}->sum(fn ($l) => $l->totalNeto()), 2),
            ])
            ->filter(fn ($x) => abs((float) $x['doc']->{$campoTotal} - $x['suma']) > 0.01 * max(1, $x['lineas']) + self::EPSILON)
            ->map(fn ($x) => [
                $x['doc']->numero_formateado,
                $x['lineas'],
                $this->dinero($x['doc']->{$campoTotal}),
                $this->dinero($x['suma']),
                $this->dinero((float) $x['doc']->{$campoTotal} - $x['suma']),
            ]);

        return $this->mostrar("{$etiqueta}s cuyo total no coincide con la suma de sus líneas",
            [$etiqueta, 'Líneas', 'Total guardado', 'Suma de líneas', 'Diferencia'], $filas);
    }

    private function estadoIncoherente(int $estado, float $saldo): bool
    {
        return ($estado === 1 && $saldo > 0) || ($estado === 0 && $saldo <= 0);
    }

    private function mostrar(string $titulo, array $encabezados, Collection $filas): int
    {
        $this->newLine();

        if ($filas->isEmpty()) {
            $this->line("<info>✔</info> {$titulo}: sin casos.");

            return 0;
        }

        $this->warn("{$titulo} ({$filas->count()}):");
        $this->table($encabezados, $filas->values()->all());

        return $filas->count();
    }

    private function textoEstado(int $estado): string
    {
        return $estado === 1 ? 'Pagada' : 'Pendiente';
    }

    private function dinero($valor): string
    {
        return '$'.number_format((float) $valor, 0, ',', '.');
    }
}
