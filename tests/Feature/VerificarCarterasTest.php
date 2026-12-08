<?php

use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function verificarCliente(User $user): Cliente
{
    return Cliente::create([
        'nombre' => 'Cliente Test',
        'telefono' => '3000000001',
        'direccion' => 'Calle 2',
        'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com',
        'estado' => 1,
        'registrado_por' => $user->id,
    ]);
}

function verificarProducto(User $user): Producto
{
    return Producto::first() ?? Producto::create([
        'proveedor_id' => (Proveedor::first() ?? Proveedor::create([
            'nombre' => 'Proveedor Líneas',
            'nit' => '999999-9',
            'telefono' => '3000000009',
            'correo_electronico' => 'lineas@test.com',
            'direccion' => 'Calle 9',
            'registrado_por' => $user->id,
        ]))->id,
        'nombre' => 'Producto Test',
        'precio_compra' => 1000,
        'stockActual' => 100,
        'registrado_por' => $user->id,
    ]);
}

/** Desglose con IVA incluido de un total: [base, iva]. */
function verificarDesglose(float $total): array
{
    $base = round($total / 1.19, 2);

    return [$base, round($total - $base, 2)];
}

function verificarFactura(User $user, Cliente $cliente, int $estado, ?float $saldo, ?float $abonado = null, bool $contado = false, float $totalLineas = 50000): Factura
{
    $factura = Factura::create([
        'cliente_id' => $cliente->id,
        'fecha' => '2026-09-01',
        'total' => 50000,
        'estado' => $estado,
        'registrado_por' => $user->id,
    ]);

    [$base, $iva] = verificarDesglose($totalLineas);
    $factura->detallesFactura()->create([
        'producto_id' => verificarProducto($user)->id,
        'cantidad_producto' => 1,
        'precio_unitario' => $totalLineas,
        'subtotal' => $totalLineas,
        'base_gravable' => $base,
        'iva_linea' => $iva,
    ]);

    if ($saldo !== null) {
        $cartera = CarteraCliente::create([
            'factura_id' => $factura->id,
            'monto_total' => 50000,
            'saldo_pendiente' => $saldo,
            'estado' => $saldo > 0,
            // Contado: vence el mismo día; crédito: +30 días (igual que FacturaController::store).
            'fecha_vencimiento' => $contado ? '2026-09-01' : '2026-10-01',
        ]);

        if ($abonado) {
            Abono::create([
                'carterable_type' => CarteraCliente::class,
                'carterable_id' => $cartera->id,
                'monto' => $abonado,
                'metodo_pago' => 'efectivo',
                'registrado_por' => $user->id,
            ]);
        }
    }

    return $factura;
}

function verificarCompra(User $user, Proveedor $proveedor, int $estado, ?float $saldo, bool $anulada = false, float $totalLineas = 50000): Compra
{
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => '2026-09-01',
        'total_compra' => 50000,
        'estado' => $estado,
        'anulada' => $anulada,
        'registrado_por' => $user->id,
    ]);

    // En compras `subtotal` es el bruto antes de descuentos; el total es base + IVA.
    [$base, $iva] = verificarDesglose($totalLineas);
    $compra->detallesCompra()->create([
        'producto_id' => verificarProducto($user)->id,
        'cantidad' => 1,
        'precio_unitario' => $totalLineas + 1000,
        'subtotal' => $totalLineas + 1000,
        'descuento_tipo' => 'fijo',
        'descuento_valor' => 1000,
        'base_gravable' => $base,
        'iva_linea' => $iva,
    ]);

    if ($saldo !== null) {
        CarteraProveedor::create([
            'compra_id' => $compra->id,
            'monto_total' => 50000,
            'saldo_pendiente' => $saldo,
            'estado' => $saldo > 0,
            'anulada' => $anulada,
            'fecha_vencimiento' => '2026-10-01',
        ]);
    }

    return $compra;
}

function verificarFoto(): array
{
    return collect(['facturas', 'compras', 'cartera_clientes', 'cartera_proveedores', 'abonos'])
        ->mapWithKeys(fn ($t) => [$t => DB::table($t)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all()])
        ->all();
}

function verificarCasos(string $salida, string $verificacion): int
{
    preg_match('/\|\s*'.preg_quote($verificacion, '/').'\s*\|\s*(\d+)\s*\|/u', $salida, $m);

    return (int) ($m[1] ?? -1);
}

it('cartera:verificar lista las inconsistencias y no modifica nada', function () {
    $user = User::factory()->create();
    $cliente = verificarCliente($user);
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Test',
        'nit' => '123456-7',
        'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com',
        'direccion' => 'Calle 1',
        'registrado_por' => $user->id,
    ]);

    // Datos correctos: no deben aparecer.
    $okCredito = verificarFactura($user, $cliente, estado: 0, saldo: 30000, abonado: 20000);
    $okContado = verificarFactura($user, $cliente, estado: 1, saldo: 0, contado: true);
    $okCompra = verificarCompra($user, $proveedor, estado: 0, saldo: 50000);
    $okAnulada = verificarCompra($user, $proveedor, estado: 0, saldo: 0, anulada: true);
    // Factura antigua: la línea guarda el valor SIN IVA y sin desglose (42.016,81 × 1,19 = 50.000).
    $okAntigua = verificarFactura($user, $cliente, estado: 0, saldo: 50000);
    $okAntigua->detallesFactura()->update(['subtotal' => 42016.81, 'base_gravable' => null, 'iva_linea' => null]);

    // Inconsistentes.
    $facturaPagadaConSaldo = verificarFactura($user, $cliente, estado: 1, saldo: 50000);
    $facturaSinCartera = verificarFactura($user, $cliente, estado: 0, saldo: null);
    $facturaDescuadrada = verificarFactura($user, $cliente, estado: 0, saldo: 45000, abonado: 20000);
    $compraPendienteSinSaldo = verificarCompra($user, $proveedor, estado: 0, saldo: 0);
    $compraSinCartera = verificarCompra($user, $proveedor, estado: 1, saldo: null);
    $facturaLineasMal = verificarFactura($user, $cliente, estado: 0, saldo: 50000, totalLineas: 40000);
    $compraLineasMal = verificarCompra($user, $proveedor, estado: 0, saldo: 50000, totalLineas: 30000);
    $huerfano = Abono::create([
        'carterable_type' => CarteraProveedor::class,
        'carterable_id' => 999999,
        'monto' => 1234,
        'metodo_pago' => 'efectivo',
        'registrado_por' => $user->id,
    ]);

    $antes = verificarFoto();

    $codigo = Artisan::call('cartera:verificar');
    $salida = Artisan::output();

    expect($codigo)->toBe(0)
        ->and(verificarFoto())->toBe($antes)
        ->and(verificarCasos($salida, 'Facturas con estado distinto al saldo'))->toBe(1)
        ->and(verificarCasos($salida, 'Compras con estado distinto al saldo'))->toBe(1)
        ->and(verificarCasos($salida, 'Facturas sin cartera'))->toBe(1)
        ->and(verificarCasos($salida, 'Compras sin cartera'))->toBe(1)
        // Pagada con saldo 50.000 sin abonos está bien; descuadrada: 45.000 ≠ 50.000 − 20.000.
        ->and(verificarCasos($salida, 'Carteras de clientes con saldo descuadrado'))->toBe(1)
        // Pendiente con saldo 0 y sin abonos (no es de contado): esperado 50.000.
        ->and(verificarCasos($salida, 'Carteras de proveedores con saldo descuadrado'))->toBe(1)
        ->and(verificarCasos($salida, 'Abonos sin cartera'))->toBe(1)
        ->and(verificarCasos($salida, 'Facturas con total distinto a sus líneas'))->toBe(1)
        ->and(verificarCasos($salida, 'Compras con total distinto a sus líneas'))->toBe(1)
        ->and($salida)->toContain($facturaLineasMal->numero_formateado)
        ->and($salida)->toContain($compraLineasMal->numero_formateado)
        ->and($salida)->toContain('Se encontraron 9 casos a revisar')
        ->and($salida)->toContain('NO se modificó ningún dato')
        ->and($salida)->toContain('$1.234');

    // Los ids problemáticos aparecen en las tablas de detalle; los correctos no.
    foreach ([$facturaPagadaConSaldo, $facturaSinCartera, $compraPendienteSinSaldo, $compraSinCartera, $huerfano] as $m) {
        expect($salida)->toMatch('/\|\s*'.$m->id.'\s*\|/');
    }
});

it('cartera:verificar informa cuando no hay inconsistencias', function () {
    $user = User::factory()->create();
    verificarFactura($user, verificarCliente($user), estado: 1, saldo: 0, contado: true);

    Artisan::call('cartera:verificar');

    expect(Artisan::output())->toContain('No se encontraron inconsistencias.');
});

it('editar una factura enviando estado no cambia su estado', function () {
    $user = User::factory()->create();
    $cliente = verificarCliente($user);
    $factura = verificarFactura($user, $cliente, estado: 0, saldo: 50000);

    $this->actingAs($user)
        ->put(route('facturas.update', $factura->id), [
            'cliente_id' => $cliente->id,
            'fecha' => '2026-09-02',
            'estado' => 1,
            'observaciones' => 'Editada',
        ])
        ->assertRedirect(route('facturas.index'))
        ->assertSessionHasNoErrors();

    $factura->refresh();
    expect((int) $factura->estado)->toBe(0)
        ->and($factura->observaciones)->toBe('Editada')
        ->and($factura->fecha->format('Y-m-d'))->toBe('2026-09-02');
});

it('editar una factura ya no exige el campo estado', function () {
    $user = User::factory()->create();
    $cliente = verificarCliente($user);
    $factura = verificarFactura($user, $cliente, estado: 1, saldo: 0, contado: true);

    $this->actingAs($user)
        ->put(route('facturas.update', $factura->id), [
            'cliente_id' => $cliente->id,
            'fecha' => '2026-09-01',
        ])
        ->assertSessionHasNoErrors();

    expect((int) $factura->fresh()->estado)->toBe(1);
});
