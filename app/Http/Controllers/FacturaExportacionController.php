<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroFacturasRequest;
use App\Models\Factura;
use App\Support\ExcelSimple;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Exportaciones del listado de facturas (PDF, Excel e impresión en lote).
 * Reciben los mismos filtros que la pantalla y usan la misma consulta
 * (Factura::scopeFiltrarListado), así nunca dan resultados distintos.
 */
class FacturaExportacionController extends Controller
{
    /** Máximo de facturas por impresión en lote (una página por factura). */
    public const LIMITE_IMPRESION = 200;

    public function pdf(FiltroFacturasRequest $request)
    {
        $reporte = $this->reporte($request);

        $pdf = Pdf::loadView('facturas.reporte-pdf', $reporte)->setPaper('letter', 'landscape');

        // "Página X de Y" en el pie: dompdf no calcula el total de páginas desde CSS.
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 90, $canvas->get_height() - 25,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.61, 0.64, 0.69]
        );

        return $pdf->stream($request->nombreArchivo().'.pdf');
    }

    public function excel(FiltroFacturasRequest $request)
    {
        $reporte = $this->reporte($request);
        $e = ExcelSimple::class;
        $dinero = fn ($v, $anulada = false) => ['v' => (float) $v, 's' => $anulada ? $e::ESTILO_DINERO_ANULADA : $e::ESTILO_DINERO];
        $texto = fn ($v, $anulada = false) => ['v' => $v, 's' => $anulada ? $e::ESTILO_ANULADA : $e::ESTILO_NORMAL];

        $filas = [
            [['v' => config('kairos.nombre'), 's' => $e::ESTILO_TITULO]],
            ['NIT: '.config('kairos.nit').' · '.config('kairos.direccion')],
            [['v' => 'Reporte de facturas', 's' => $e::ESTILO_NEGRITA]],
            ['Período: '.$reporte['periodo'].' · Estado: '.$reporte['estado'].($reporte['busqueda'] ? ' · Búsqueda: "'.$reporte['busqueda'].'"' : '')],
            ['Generado: '.now()->format('d/m/Y h:i A')],
            [],
            array_map(fn ($t) => ['v' => $t, 's' => $e::ESTILO_ENCABEZADO],
                ['Número', 'Fecha', 'Cliente', 'Base', 'IVA', 'Total', 'Abonado', 'Saldo', 'Estado']),
        ];

        foreach ($reporte['filas'] as $f) {
            $a = $f['anulada'];
            $filas[] = [
                $texto($f['numero'], $a),
                ['v' => $f['fecha'], 's' => $e::ESTILO_FECHA],
                $texto($f['cliente'], $a),
                $dinero($f['base'], $a), $dinero($f['iva'], $a), $dinero($f['total'], $a),
                $dinero($f['abonado'], $a), $dinero($f['saldo'], $a),
                $texto($a ? 'ANULADA' : $f['estado'], $a),
            ];
        }

        $t = $reporte['totales'];
        $negrita = fn ($v) => ['v' => (float) $v, 's' => $e::ESTILO_DINERO_NEGRITA];
        $filas[] = [];
        $filas[] = [
            ['v' => 'TOTALES', 's' => $e::ESTILO_NEGRITA], '',
            ['v' => $t['cantidad'].' factura(s)', 's' => $e::ESTILO_NEGRITA],
            $negrita($t['base']), $negrita($t['iva']), $negrita($t['total']), $negrita($t['abonado']), $negrita($t['saldo']), '',
        ];
        $filas[] = [];
        $filas[] = [$this->notaAnuladas($t['anuladas'])];
        $filas[] = ['Abonado: lo pagado de cada factura (incluye las ventas de contado, que se pagan al emitirlas).'];

        $contenido = ExcelSimple::generar($filas, [10, 12, 34, 14, 14, 14, 14, 14, 12], 'Facturas');

        return response($contenido, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$request->nombreArchivo().'.xlsx"',
        ]);
    }

    public function imprimir(FiltroFacturasRequest $request)
    {
        $filtros = $request->filtros();
        $cantidad = Factura::filtrarListado($filtros)->count();

        if ($cantidad === 0) {
            return redirect()->route('facturas.index', $filtros)
                ->with('error', 'No hay facturas que cumplan el filtro para imprimir.');
        }

        if ($cantidad > self::LIMITE_IMPRESION) {
            return redirect()->route('facturas.index', $filtros)
                ->with('error', "El filtro tiene {$cantidad} facturas y el máximo para imprimir es "
                    .self::LIMITE_IMPRESION.'. Usa un rango de fechas más corto.');
        }

        // Medido: 200 facturas tardan ~130 s y usan ~500 MB con dompdf; el límite normal
        // (120 s, 512 MB en XAMPP) no alcanza. Solo se amplía para esta acción.
        set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $facturas = $this->consulta($filtros)
            ->with(['vendedor', 'detallesFactura.producto', 'usuario'])
            ->get();

        return Pdf::loadView('facturas.pdf.lote', [
            'facturas' => $facturas,
            'periodo' => $request->periodoTexto(),
        ])->setPaper('letter')->stream($request->nombreArchivo().'_impresion.pdf');
    }

    /** Consulta filtrada, ordenada por número de factura ascendente. */
    private function consulta(array $filtros)
    {
        return Factura::with(['cliente', 'carteraCliente'])
            ->filtrarListado($filtros)
            ->orderByRaw('COALESCE(numero, id)')
            ->orderBy('id');
    }

    /**
     * Filas y totales del reporte (los mismos para PDF y Excel).
     * Las anuladas aparecen en la tabla pero no suman.
     */
    private function reporte(FiltroFacturasRequest $request): array
    {
        $facturas = $this->consulta($request->filtros())->get();
        $filas = $facturas->map(fn (Factura $f) => [
            'numero' => $f->numero_formateado,
            'fecha' => $f->fecha,
            'cliente' => $f->cliente->nombre ?? '—',
            'base' => (float) $f->subtotal,
            'iva' => (float) $f->iva,
            'total' => (float) $f->total,
            'abonado' => $f->montoAbonado(),
            'saldo' => $f->saldoPendiente(),
            'estado' => $f->estadoListado(),
            'anulada' => $f->estadoListado() === 'Anulada',
        ]);

        return [
            'filas' => $filas,
            'totales' => $this->totales($filas),
            'periodo' => $request->periodoTexto(),
            'estado' => $request->estadoTexto(),
            'busqueda' => $request->filtros()['q'] ?? null,
            'notaAnuladas' => $this->notaAnuladas($filas->where('anulada', true)->count()),
        ];
    }

    private function totales(Collection $filas): array
    {
        $vigentes = $filas->where('anulada', false);
        $suma = fn ($campo) => round($vigentes->sum($campo), 2);

        return [
            'cantidad' => $vigentes->count(),
            'anuladas' => $filas->count() - $vigentes->count(),
            'base' => $suma('base'),
            'iva' => $suma('iva'),
            'total' => $suma('total'),
            'abonado' => $suma('abonado'),
            'saldo' => $suma('saldo'),
        ];
    }

    private function notaAnuladas(int $anuladas): string
    {
        return $anuladas > 0
            ? "Nota: {$anuladas} factura(s) ANULADA(S) se muestran en la lista pero no suman en los totales."
            : 'Nota: las facturas anuladas se muestran marcadas como ANULADA y no suman en los totales.';
    }
}
