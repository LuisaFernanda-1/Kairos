<?php

use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Support\Dinero;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

/*
 * Arreglos de los riesgos bajos de la auditoría contable.
 */

function bajoBase(User $user, int $stock = 10): array
{
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Test', 'nit' => '123456-7', 'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com', 'direccion' => 'Calle 1', 'registrado_por' => $user->id,
    ]);
    $producto = Producto::create([
        'proveedor_id' => $proveedor->id, 'nombre' => 'Creatina', 'precio_compra' => 8000,
        'precio_venta1' => 10000, 'stockActual' => $stock, 'stockMinimo' => 1, 'estado' => 1, 'registrado_por' => $user->id,
    ]);
    $cliente = Cliente::create([
        'nombre' => 'Cliente Test', 'telefono' => '3000000001', 'direccion' => 'Calle 2', 'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com', 'estado' => 1, 'registrado_por' => $user->id,
    ]);

    return compact('proveedor', 'producto', 'cliente');
}

function bajoFactura(Cliente $cliente, Producto $producto, int $cantidad = 1, ?string $fecha = null): array
{
    return [
        'cliente_id' => $cliente->id,
        'fecha' => $fecha ?? now()->format('Y-m-d\TH:i'),
        'modalidad_pago' => 'credito',
        'detalles' => [['producto_id' => $producto->id, 'cantidad' => $cantidad, 'precio_unitario' => 10000]],
    ];
}

// ---------- 14. Numeración consecutiva ----------

it('numera las facturas con su propio consecutivo y una factura fallida no consume número', function () {
    $user = User::factory()->create();
    ['producto' => $producto, 'cliente' => $cliente] = bajoBase($user, stock: 5);

    $this->actingAs($user)->post(route('facturas.store'), bajoFactura($cliente, $producto))->assertSessionHasNoErrors();

    // Falla por stock insuficiente: se revierte todo, incluido el consecutivo.
    $this->post(route('facturas.store'), bajoFactura($cliente, $producto, cantidad: 99))->assertSessionHas('error');

    // Simula el hueco que deja MySQL en los id cuando una transacción falla.
    DB::table('facturas')->insert([
        'id' => 50, 'numero' => null, 'cliente_id' => $cliente->id, 'fecha' => now(), 'total' => 0,
        'estado' => 0, 'registrado_por' => $user->id, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('facturas')->where('id', 50)->delete();

    $this->post(route('facturas.store'), bajoFactura($cliente, $producto))->assertSessionHasNoErrors();

    $facturas = Factura::orderBy('id')->get();
    expect($facturas->pluck('numero')->all())->toBe([1, 2])
        ->and($facturas->last()->id)->toBeGreaterThan(50)
        ->and($facturas->last()->numero_formateado)->toBe('#0002')
        ->and(DB::table('consecutivos')->where('clave', 'factura')->value('ultimo'))->toBe(2);

    // El número (no el id) es el que se ve en la lista y en el PDF.
    $this->get(route('facturas.index'))->assertSee('#0002');
    $this->get(route('facturas.pdf', $facturas->last()->id))->assertOk();
});

it('continúa la numeración existente si falta el registro del consecutivo', function () {
    $user = User::factory()->create();
    ['producto' => $producto, 'cliente' => $cliente] = bajoBase($user);
    DB::table('consecutivos')->delete();
    Factura::create(['numero' => 16, 'cliente_id' => $cliente->id, 'fecha' => now(), 'total' => 0, 'estado' => 0, 'registrado_por' => $user->id]);

    $this->actingAs($user)->post(route('facturas.store'), bajoFactura($cliente, $producto))->assertSessionHasNoErrors();

    expect(Factura::max('numero'))->toBe(17);
});

// ---------- 15. Reparto del descuento general ----------

it('reparte en centavos: suma exacta y ninguna línea recibe más de su valor', function () {
    mt_srand(20260925);

    for ($caso = 0; $caso < 500; $caso++) {
        $valores = [];
        for ($i = 0, $n = mt_rand(1, 6); $i < $n; $i++) {
            // Mezcla líneas grandes y muy pequeñas (el caso que antes rompía la última línea).
            $valores[] = mt_rand(0, 3) === 0 ? mt_rand(1, 99) / 100 : mt_rand(100, 5000000) / 100;
        }
        $total = round(array_sum($valores), 2);
        $descuento = round($total * mt_rand(0, 100) / 100, 2);

        $partes = Dinero::repartirProporcional($descuento, $valores);

        expect(round(array_sum($partes), 2))->toBe($descuento);
        foreach ($partes as $i => $p) {
            expect($p)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual($valores[$i]);
        }
    }
});

it('no desborda con montos de decenas de millones', function () {
    $partes = Dinero::repartirProporcional(35000000.55, [60000000.00, 25000000.33, 0.01]);

    expect(round(array_sum($partes), 2))->toBe(35000000.55)
        ->and($partes[2])->toBeLessThanOrEqual(0.01);
});

it('las líneas de la factura y de la compra suman exactamente el total con descuento general', function () {
    mt_srand(7);

    for ($caso = 0; $caso < 200; $caso++) {
        $lineas = [];
        for ($i = 0, $n = mt_rand(1, 5); $i < $n; $i++) {
            $lineas[] = ['precio_unitario' => mt_rand(1, 200000) / 100 * (mt_rand(0, 4) ? 100 : 1), 'cantidad' => mt_rand(1, 7)];
        }
        $pct = mt_rand(1, 100);

        $f = Factura::desglosarFactura($lineas, 'porcentaje', $pct);
        $c = Compra::desglosarCompra($lineas, 'porcentaje', $pct);

        expect(round(array_sum(array_column($f['lineas'], 'total')), 2))->toBe($f['total'])
            ->and(round(array_sum(array_column($c['lineas'], 'total')), 2))->toBe($c['total']);
        foreach ([...$f['lineas'], ...$c['lineas']] as $l) {
            expect($l['total'])->toBeGreaterThanOrEqual(0.0)
                ->and(round($l['base'] + $l['iva'] + $l['redondeo'], 2))->toBe($l['total'])
                ->and(abs($l['redondeo']))->toBeLessThanOrEqual(0.01);
        }
    }
});

// ---------- 16. Fechas ----------

it('no acepta facturas con fecha futura pero sí cualquier hora de hoy', function () {
    $user = User::factory()->create();
    ['producto' => $producto, 'cliente' => $cliente] = bajoBase($user);

    $this->actingAs($user)
        ->post(route('facturas.store'), bajoFactura($cliente, $producto, fecha: now()->addDay()->format('Y-m-d\T08:00')))
        ->assertSessionHasErrors('fecha');

    $this->post(route('facturas.store'), bajoFactura($cliente, $producto, fecha: now()->format('Y-m-d\T23:58')))
        ->assertSessionHasNoErrors();

    expect(Factura::count())->toBe(1);
});

// ---------- 17. Errores técnicos no se muestran al usuario ----------

it('muestra las reglas de negocio pero oculta los errores técnicos', function () {
    $user = User::factory()->create();
    ['producto' => $producto, 'cliente' => $cliente] = bajoBase($user, stock: 1);

    // Regla de negocio: el usuario ve el motivo.
    $this->actingAs($user)->post(route('facturas.store'), bajoFactura($cliente, $producto, cantidad: 5))
        ->assertSessionHas('error', 'No hay suficiente stock para: Creatina');

    // Error técnico: mensaje genérico y detalle solo en el log.
    CarteraCliente::creating(fn () => throw new RuntimeException('SQLSTATE[42S22] columna secreta'));
    Log::spy();

    $this->post(route('facturas.store'), bajoFactura($cliente, $producto))
        ->assertSessionHas('error', 'No se pudo crear la factura. Intente de nuevo o contacte al administrador.');

    Log::shouldHaveReceived('error')->withArgs(fn ($msg, $ctx) => $ctx['exception']->getMessage() === 'SQLSTATE[42S22] columna secreta')->once();
    expect(Factura::count())->toBe(0);
});

// ---------- 18. Mensaje de pago parcial ----------

it('un pago parcial no dice que la factura quedó pagada', function () {
    $user = User::factory()->create();
    ['cliente' => $cliente] = bajoBase($user);
    $factura = Factura::create(['numero' => 1, 'cliente_id' => $cliente->id, 'fecha' => now(), 'total' => 10000, 'estado' => 0, 'registrado_por' => $user->id]);
    CarteraCliente::create(['factura_id' => $factura->id, 'monto_total' => 10000, 'saldo_pendiente' => 10000, 'estado' => true]);

    $this->actingAs($user)
        ->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo', 'monto' => 4000])
        ->assertJsonPath('message', 'Abono de $4,000.00 registrado en la factura #0001. Saldo pendiente: $6,000.00.');

    $this->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo'])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'marcada como PAGADA'));
});
