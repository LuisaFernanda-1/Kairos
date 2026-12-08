<?php

use App\Http\Controllers\FacturaExportacionController;
use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function exportCliente(User $user, string $nombre = 'Cliente Export'): Cliente
{
    return Cliente::create([
        'nombre' => $nombre,
        'telefono' => '3000000009',
        'direccion' => 'Calle 9',
        'nit' => '900123-'.random_int(1, 9),
        'correo_electronico' => 'export@test.com',
        'estado' => 1,
        'registrado_por' => $user->id,
    ]);
}

/** Factura con cartera. $saldo null = sin cartera; $anulada cierra la cartera como lo hace anular(). */
function exportFactura(User $user, Cliente $cliente, string $fecha, float $total, ?float $saldo, bool $anulada = false): Factura
{
    static $numero = 0;
    $numero++;

    $factura = Factura::create([
        'numero' => $numero,
        'cliente_id' => $cliente->id,
        'fecha' => $fecha.' 10:00:00',
        'subtotal' => round($total / 1.19, 2),
        'iva' => round($total - round($total / 1.19, 2), 2),
        'total' => $total,
        'estado' => ($saldo ?? 0) > 0 ? 0 : 1,
        'registrado_por' => $user->id,
    ]);

    if ($saldo !== null) {
        $cartera = CarteraCliente::create([
            'factura_id' => $factura->id,
            'monto_total' => $total,
            'saldo_pendiente' => $saldo,
            'estado' => $saldo > 0,
        ]);
        if ($anulada) {
            $cartera->anular();
        }
    }

    if ($anulada) {
        $factura->anulada = true;
        $factura->motivo_anulacion = 'Prueba';
        $factura->save();
    }

    return $factura->fresh();
}

/** Filas del .xlsx devuelto por la exportación: [ref => valor], con números como float. */
function exportLeerExcel(string $contenido): array
{
    $ruta = tempnam(sys_get_temp_dir(), 'xlsx-test');
    file_put_contents($ruta, $contenido);
    $zip = new ZipArchive;
    $zip->open($ruta);
    $hoja = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
    $zip->close();
    @unlink($ruta);

    $filas = [];
    foreach ($hoja->sheetData->row as $row) {
        $fila = [];
        foreach ($row->c as $c) {
            $col = preg_replace('/\d+/', '', (string) $c['r']);
            $fila[$col] = isset($c->is) ? (string) $c->is->t : (isset($c->v) ? (float) $c->v : null);
        }
        $filas[] = $fila;
    }

    return $filas;
}

/** Números de factura (columna A) de las filas de datos del Excel. */
function exportNumeros(array $filas): array
{
    return array_values(array_map(fn ($f) => $f['A'],
        array_filter($filas, fn ($f) => isset($f['A']) && str_starts_with((string) $f['A'], '#'))));
}

function exportTotales(array $filas): array
{
    return collect($filas)->first(fn ($f) => ($f['A'] ?? null) === 'TOTALES');
}

beforeEach(function () {
    $this->user = User::factory()->admin()->create();
    $this->cliente = exportCliente($this->user);
    $this->actingAs($this->user);
});

it('la exportación con filtro de fechas incluye solo las facturas del rango', function () {
    $abril = exportFactura($this->user, $this->cliente, '2026-04-30', 10000, 10000);
    $mayo1 = exportFactura($this->user, $this->cliente, '2026-05-01', 20000, 0);
    $mayo31 = exportFactura($this->user, $this->cliente, '2026-05-31', 30000, 30000);
    $junio = exportFactura($this->user, $this->cliente, '2026-06-01', 40000, 0);

    $filtros = ['desde' => '2026-05-01', 'hasta' => '2026-05-31'];

    $excel = $this->get(route('facturas.exportar.excel', $filtros))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="facturas_2026-05-01_a_2026-05-31.xlsx"');
    $filas = exportLeerExcel($excel->getContent());

    expect(exportNumeros($filas))->toBe([$mayo1->numero_formateado, $mayo31->numero_formateado]);
    expect(exportTotales($filas))->toMatchArray(['C' => '2 factura(s)', 'F' => 50000.0, 'G' => 20000.0, 'H' => 30000.0]);

    // El PDF usa la misma consulta y se nombra con el período.
    $this->get(route('facturas.exportar.pdf', $filtros))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=facturas_2026-05-01_a_2026-05-31.pdf');

    // La pantalla muestra exactamente las mismas facturas.
    $html = $this->get(route('facturas.index', $filtros))->assertOk()->getContent();
    expect($html)->toContain('>'.$mayo1->numero_formateado.'<')->toContain('>'.$mayo31->numero_formateado.'<')
        ->not->toContain('>'.$abril->numero_formateado.'<')->not->toContain('>'.$junio->numero_formateado.'<');
});

it('sin fechas exporta todas las facturas y el archivo se llama facturas_todas', function () {
    exportFactura($this->user, $this->cliente, '2025-01-15', 10000, 0);
    exportFactura($this->user, $this->cliente, '2026-09-01', 20000, 5000);

    $res = $this->get(route('facturas.exportar.excel'))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="facturas_todas.xlsx"');

    expect(exportNumeros(exportLeerExcel($res->getContent())))->toHaveCount(2);
});

it('las anuladas aparecen marcadas pero no suman en los totales', function () {
    exportFactura($this->user, $this->cliente, '2026-05-10', 20000, 0);
    $anulada = exportFactura($this->user, $this->cliente, '2026-05-11', 99000, 99000, anulada: true);
    exportFactura($this->user, $this->cliente, '2026-05-12', 30000, 30000);

    $filas = exportLeerExcel($this->get(route('facturas.exportar.excel', ['desde' => '2026-05-01', 'hasta' => '2026-05-31']))->getContent());

    $filaAnulada = collect($filas)->first(fn ($f) => ($f['A'] ?? null) === $anulada->numero_formateado);
    expect($filaAnulada['I'])->toBe('ANULADA')
        ->and(exportTotales($filas))->toMatchArray([
            'C' => '2 factura(s)',
            'F' => 50000.0,   // 20.000 + 30.000, sin los 99.000 de la anulada
            'G' => 20000.0,
            'H' => 30000.0,
        ])
        ->and(collect($filas)->pluck('A')->implode(' '))->toContain('1 factura(s) ANULADA(S)');
});

it('el filtro de estado se respeta y coincide con el estado que muestra el listado', function () {
    $pagada = exportFactura($this->user, $this->cliente, '2026-05-01', 10000, 0);
    $sinCartera = exportFactura($this->user, $this->cliente, '2026-05-02', 11000, null);
    $parcial = exportFactura($this->user, $this->cliente, '2026-05-03', 12000, 5000);
    $pendiente = exportFactura($this->user, $this->cliente, '2026-05-04', 13000, 13000);
    $anulada = exportFactura($this->user, $this->cliente, '2026-05-05', 14000, 14000, anulada: true);

    $esperado = [
        'pagada' => [$pagada, $sinCartera],
        'parcial' => [$parcial],
        'pendiente' => [$pendiente],
        'anulada' => [$anulada],
    ];

    foreach ($esperado as $estado => $facturas) {
        $numeros = array_map(fn ($f) => $f->numero_formateado, $facturas);

        // La consulta del servidor da lo mismo que el estado calculado fila por fila.
        $porConsulta = Factura::filtrarListado(['estado' => $estado])->get()->map->numero_formateado->sort()->values()->all();
        $porEstado = Factura::with('carteraCliente')->get()
            ->filter(fn ($f) => $f->estadoListado() === Factura::ESTADOS_LISTADO[$estado])
            ->map->numero_formateado->sort()->values()->all();
        expect($porConsulta)->toBe($porEstado)->toBe($numeros);

        $filas = exportLeerExcel($this->get(route('facturas.exportar.excel', ['estado' => $estado]))->getContent());
        expect(exportNumeros($filas))->toBe($numeros);
    }
});

it('la búsqueda filtra por cliente o por número', function () {
    $otro = exportCliente($this->user, 'Gimnasio Titanes');
    $a = exportFactura($this->user, $this->cliente, '2026-05-01', 10000, 0);
    $b = exportFactura($this->user, $otro, '2026-05-02', 20000, 0);

    expect(exportNumeros(exportLeerExcel($this->get(route('facturas.exportar.excel', ['q' => 'titanes']))->getContent())))
        ->toBe([$b->numero_formateado]);
    expect(exportNumeros(exportLeerExcel($this->get(route('facturas.exportar.excel', ['q' => $a->numero_formateado]))->getContent())))
        ->toBe([$a->numero_formateado]);
});

it('rechaza desde mayor que hasta en la pantalla y en las exportaciones', function () {
    $filtros = ['desde' => '2026-05-31', 'hasta' => '2026-05-01'];

    foreach (['facturas.index', 'facturas.exportar.pdf', 'facturas.exportar.excel', 'facturas.imprimir'] as $ruta) {
        $this->get(route($ruta, $filtros))
            ->assertRedirect(route('facturas.index'))
            ->assertSessionHasErrors(['hasta' => 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".']);
    }
});

it('imprimir genera un solo PDF con las facturas del filtro', function () {
    exportFactura($this->user, $this->cliente, '2026-05-01', 10000, 0);
    exportFactura($this->user, $this->cliente, '2026-05-02', 20000, 20000);

    $this->get(route('facturas.imprimir', ['desde' => '2026-05-01', 'hasta' => '2026-05-31']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->get(route('facturas.imprimir', ['desde' => '2020-01-01', 'hasta' => '2020-01-31']))
        ->assertRedirect()
        ->assertSessionHas('error', 'No hay facturas que cumplan el filtro para imprimir.');
});

it('imprimir rechaza más de 200 facturas y pide un rango más corto', function () {
    $limite = FacturaExportacionController::LIMITE_IMPRESION;
    $filas = [];
    for ($i = 1; $i <= $limite + 1; $i++) {
        $filas[] = [
            'numero' => 1000 + $i, 'cliente_id' => $this->cliente->id, 'fecha' => '2026-05-15 10:00:00',
            'subtotal' => 840.34, 'iva' => 159.66, 'total' => 1000, 'estado' => 1,
            'registrado_por' => $this->user->id, 'created_at' => now(), 'updated_at' => now(),
        ];
    }
    Factura::insert($filas);

    $this->get(route('facturas.imprimir', ['desde' => '2026-05-01', 'hasta' => '2026-05-31']))
        ->assertRedirect(route('facturas.index', ['desde' => '2026-05-01', 'hasta' => '2026-05-31']))
        ->assertSessionHas('error', 'El filtro tiene '.($limite + 1).' facturas y el máximo para imprimir es '.$limite.'. Usa un rango de fechas más corto.');
});
