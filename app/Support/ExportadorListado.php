<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exporta un listado (Excel o PDF) en el servidor con TODOS los registros del filtro,
 * no solo la página visible. Lo usan los listados paginados.
 *
 * Columnas: ['titulo' => 'Total', 'tipo' => 'texto'|'dinero'|'fecha', 'ancho' => 14].
 * Filas: lista de valores en el mismo orden; la clave '_anulada' => true las marca
 * (se muestran tachadas y no suman en los totales de las columnas de dinero).
 */
class ExportadorListado
{
    public const FORMATOS = ['excel', 'pdf'];

    /**
     * @param  array<int, array{titulo: string, tipo?: string, ancho?: float}>  $columnas
     * @param  iterable<int, array>  $filas
     * @param  array<string, string>  $filtros  etiqueta => valor, para el encabezado
     */
    public static function responder(string $formato, string $titulo, array $columnas, iterable $filas, array $filtros, string $archivo): Response
    {
        $filas = collect($filas)->values();
        $totales = self::totales($columnas, $filas);

        return $formato === 'pdf'
            ? self::pdf($titulo, $columnas, $filas, $filtros, $totales, $archivo)
            : self::excel($titulo, $columnas, $filas, $filtros, $totales, $archivo);
    }

    /** Suma de cada columna de dinero, sin las filas anuladas. Null en las demás. */
    private static function totales(array $columnas, $filas): array
    {
        $vigentes = $filas->reject(fn ($f) => $f['_anulada'] ?? false);

        return collect($columnas)->map(fn ($c, $i) => ($c['tipo'] ?? 'texto') === 'dinero'
            ? round($vigentes->sum(fn ($f) => (float) ($f[$i] ?? 0)), 2)
            : null)->all();
    }

    private static function excel(string $titulo, array $columnas, $filas, array $filtros, array $totales, string $archivo): Response
    {
        $e = ExcelSimple::class;
        $contenido = [
            [['v' => config('kairos.nombre'), 's' => $e::ESTILO_TITULO]],
            ['NIT: '.config('kairos.nit').' · '.config('kairos.direccion')],
            [['v' => $titulo, 's' => $e::ESTILO_NEGRITA]],
            [collect($filtros)->map(fn ($v, $k) => "$k: $v")->implode(' · ') ?: 'Sin filtros'],
            ['Generado: '.now()->format('d/m/Y h:i A')],
            [],
            array_map(fn ($c) => ['v' => $c['titulo'], 's' => $e::ESTILO_ENCABEZADO], $columnas),
        ];

        foreach ($filas as $fila) {
            $anulada = $fila['_anulada'] ?? false;
            $celdas = [];
            foreach ($columnas as $i => $c) {
                $v = $fila[$i] ?? '';
                $celdas[] = match ($c['tipo'] ?? 'texto') {
                    'dinero' => ['v' => (float) $v, 's' => $anulada ? $e::ESTILO_DINERO_ANULADA : $e::ESTILO_DINERO],
                    'fecha' => $v instanceof CarbonInterface ? ['v' => $v, 's' => $e::ESTILO_FECHA] : (string) $v,
                    default => ['v' => (string) $v, 's' => $anulada ? $e::ESTILO_ANULADA : $e::ESTILO_NORMAL],
                };
            }
            $contenido[] = $celdas;
        }

        if (array_filter($totales, fn ($t) => $t !== null)) {
            $contenido[] = [];
            $contenido[] = array_map(fn ($t, $i) => $t === null
                ? ($i === 0 ? ['v' => 'TOTALES', 's' => $e::ESTILO_NEGRITA] : '')
                : ['v' => $t, 's' => $e::ESTILO_DINERO_NEGRITA], $totales, array_keys($totales));
        }

        $xlsx = ExcelSimple::generar($contenido, array_map(fn ($c) => $c['ancho'] ?? 16, $columnas), mb_substr($titulo, 0, 31));

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$archivo.'.xlsx"',
        ]);
    }

    private static function pdf(string $titulo, array $columnas, $filas, array $filtros, array $totales, string $archivo): Response
    {
        $pdf = Pdf::loadView('reportes.listado-pdf', compact('titulo', 'columnas', 'filas', 'filtros', 'totales'))
            ->setPaper('letter', 'landscape');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text(
            $canvas->get_width() - 90, $canvas->get_height() - 25,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.61, 0.64, 0.69]
        );

        return $pdf->stream($archivo.'.pdf');
    }
}
