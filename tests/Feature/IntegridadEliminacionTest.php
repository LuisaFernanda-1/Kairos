<?php

use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Crea una factura a crédito de 3 unidades con su detalle y cartera.
 * El producto queda con stock 7 (10 iniciales - 3 vendidos).
 */
function integridadCrearFactura(User $user): array
{
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Test',
        'nit' => '123456-7',
        'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com',
        'direccion' => 'Calle 1',
        'registrado_por' => $user->id,
    ]);

    $producto = Producto::create([
        'proveedor_id' => $proveedor->id,
        'nombre' => 'Producto Test',
        'precio_compra' => 10000,
        'stockActual' => 7,
        'registrado_por' => $user->id,
    ]);

    $cliente = Cliente::create([
        'nombre' => 'Cliente Test',
        'telefono' => '3000000001',
        'direccion' => 'Calle 2',
        'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com',
        'registrado_por' => $user->id,
    ]);

    $factura = Factura::create([
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'total' => 30000,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);

    $factura->detallesFactura()->create([
        'producto_id' => $producto->id,
        'cantidad_producto' => 3,
        'precio_unitario' => 10000,
        'subtotal' => 30000,
    ]);

    $cartera = CarteraCliente::create([
        'factura_id' => $factura->id,
        'monto_total' => 30000,
        'saldo_pendiente' => 30000,
        'estado' => true,
    ]);

    return compact('producto', 'factura', 'cartera');
}

function integridadCrearAbono(User $user, $cartera, bool $anulado = false): Abono
{
    return Abono::create([
        'carterable_type' => get_class($cartera),
        'carterable_id' => $cartera->id,
        'monto' => 5000,
        'metodo_pago' => 'efectivo',
        'registrado_por' => $user->id,
        'anulado' => $anulado,
    ]);
}

it('anula una factura sin abonos: conserva el documento, devuelve el stock con kardex y cierra la cartera', function () {
    $user = User::factory()->admin()->create();
    ['producto' => $producto, 'factura' => $factura, 'cartera' => $cartera] = integridadCrearFactura($user);

    $this->actingAs($user)
        ->post(route('facturas.anular', $factura->id), ['motivo' => 'Factura con error de cliente'])
        ->assertRedirect(route('facturas.index'))
        ->assertSessionHas('successMsg');

    $factura->refresh();
    expect($factura->anulada)->toBeTrue()
        ->and($factura->motivo_anulacion)->toBe('Factura con error de cliente')
        ->and($factura->anulada_por)->toBe($user->id)
        ->and($factura->fecha_anulacion)->not->toBeNull()
        ->and((int) $factura->estado)->toBe(0)
        ->and($factura->detallesFactura()->count())->toBe(1)
        ->and($producto->fresh()->stockActual)->toEqual(10);

    $cartera->refresh();
    expect($cartera->anulada)->toBeTrue()
        ->and((float) $cartera->saldo_pendiente)->toBe(0.0)
        ->and($cartera->estadoTexto())->toBe('Anulada');

    $movimiento = MovimientoStock::where('referencia_tipo', 'anulacion_factura')
        ->where('referencia_id', $factura->id)
        ->first();

    expect($movimiento)->not->toBeNull()
        ->and($movimiento->tipo)->toBe('entrada')
        ->and((float) $movimiento->stock_antes)->toEqual(7.0)
        ->and((float) $movimiento->stock_despues)->toEqual(10.0);

    // Recalcular (p. ej. cartera:reconciliar) no convierte la anulada en pagada.
    $cartera->recalcular();
    expect((int) $factura->fresh()->estado)->toBe(0);
});

it('no anula una factura que tiene abonos activos', function () {
    $user = User::factory()->admin()->create();
    ['producto' => $producto, 'factura' => $factura, 'cartera' => $cartera] = integridadCrearFactura($user);
    integridadCrearAbono($user, $cartera);

    $this->actingAs($user)
        ->post(route('facturas.anular', $factura->id), ['motivo' => 'motivo valido'])
        ->assertRedirect(route('facturas.index'))
        ->assertSessionHasErrors();

    expect($factura->fresh()->anulada)->toBeFalse()
        ->and($producto->fresh()->stockActual)->toEqual(7)
        ->and(Abono::count())->toBe(1);
});

it('no anula dos veces la misma factura ni devuelve el stock dos veces', function () {
    $user = User::factory()->admin()->create();
    ['producto' => $producto, 'factura' => $factura] = integridadCrearFactura($user);

    $this->actingAs($user)->post(route('facturas.anular', $factura->id), ['motivo' => 'primera vez']);
    $this->post(route('facturas.anular', $factura->id), ['motivo' => 'segunda vez'])
        ->assertSessionHasErrors();

    expect($producto->fresh()->stockActual)->toEqual(10)
        ->and($factura->fresh()->motivo_anulacion)->toBe('primera vez');
});

it('anular una factura conserva el historial de abonos anulados', function () {
    $user = User::factory()->admin()->create();
    ['factura' => $factura, 'cartera' => $cartera] = integridadCrearFactura($user);
    integridadCrearAbono($user, $cartera, anulado: true);

    $this->actingAs($user)->post(route('facturas.anular', $factura->id), ['motivo' => 'motivo valido']);

    expect($factura->fresh()->anulada)->toBeTrue()
        ->and(Abono::count())->toBe(1);
});

it('las facturas y las carteras ya no se pueden eliminar', function () {
    $user = User::factory()->admin()->create();
    ['factura' => $factura, 'cartera' => $cartera] = integridadCrearFactura($user);
    integridadCrearAbono($user, $cartera);
    integridadCrearAbono($user, $cartera, anulado: true);

    $this->actingAs($user)->delete('/facturas/'.$factura->id)->assertStatus(405);
    $this->delete('/carteraClientes/'.$cartera->id)->assertStatus(405);

    expect(Factura::find($factura->id))->not->toBeNull()
        ->and(CarteraCliente::find($cartera->id))->not->toBeNull()
        ->and(Abono::count())->toBe(2);
});


it('no elimina físicamente una compra cuya cartera tiene abonos anulados', function () {
    $user = User::factory()->admin()->create();
    ['producto' => $producto] = integridadCrearFactura($user);

    $compra = Compra::create([
        'proveedor_id' => $producto->proveedor_id,
        'fecha_compra' => now(),
        'total_compra' => 10000,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);
    $cartera = CarteraProveedor::create([
        'compra_id' => $compra->id,
        'monto_total' => 10000,
        'saldo_pendiente' => 10000,
        'estado' => true,
    ]);
    integridadCrearAbono($user, $cartera, anulado: true);

    $this->actingAs($user)
        ->delete(route('compras.destroy', $compra->id))
        ->assertSessionHas('error');

    expect(Compra::find($compra->id))->not->toBeNull();
});

it('los cambios de estado solo aceptan POST y validan los datos', function () {
    $user = User::factory()->admin()->create();
    ['producto' => $producto] = integridadCrearFactura($user);

    $this->actingAs($user)
        ->get('/cambioestadoproducto?id='.$producto->id.'&estado=0')
        ->assertStatus(405);

    $this->actingAs($user)
        ->postJson(route('cambioestadoproducto'), ['id' => 999999, 'estado' => 0])
        ->assertStatus(422);

    $this->actingAs($user)
        ->postJson(route('cambioestadoproducto'), ['id' => $producto->id, 'estado' => 0])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect((int) $producto->fresh()->estado)->toBe(0);
});
