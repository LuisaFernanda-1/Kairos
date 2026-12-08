<?php

use App\Models\CarteraProveedor;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function crearUser()
{
    return User::factory()->admin()->create(['name' => 'Admin Test', 'email' => 'admin@test.com']);
}

function crearProveedor(User $user)
{
    return Proveedor::create([
        'nombre' => 'Proveedor Test',
        'nit' => '123456-7',
        'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com',
        'direccion' => 'Calle 1',
        'registrado_por' => $user->id,
    ]);
}

function crearProducto(User $user, Proveedor $proveedor, int $stock = 50)
{
    return Producto::create([
        'proveedor_id' => $proveedor->id,
        'nombre' => 'Producto Test',
        'precio_compra' => 10000,
        'stockActual' => $stock,
        'registrado_por' => $user->id,
    ]);
}

/**
 * Crea una compra a crédito con su cartera, detalle y movimiento de stock.
 * Devuelve un arreglo con las entidades.
 */
function crearCompraCredito(User $user, Proveedor $proveedor, Producto $producto, int $cantidad = 10, float $precio = 10000)
{
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now()->subDay(),
        'total_compra' => $precio * $cantidad,
        'estado' => 0,
        'registrado_por' => $user->id,
        'subtotal_base' => $precio * $cantidad,
        'iva_total' => 0,
    ]);

    $compra->detallesCompra()->create([
        'producto_id' => $producto->id,
        'cantidad' => $cantidad,
        'precio_unitario' => $precio,
        'subtotal' => $precio * $cantidad,
    ]);

    $producto->stockActual += $cantidad;
    $producto->save();

    MovimientoStock::create([
        'producto_id' => $producto->id,
        'tipo' => 'entrada',
        'cantidad' => $cantidad,
        'stock_antes' => $producto->stockActual - $cantidad,
        'stock_despues' => $producto->stockActual,
        'referencia_tipo' => 'compra',
        'referencia_id' => $compra->id,
        'registrado_por' => $user->id,
    ]);

    $cartera = CarteraProveedor::create([
        'compra_id' => $compra->id,
        'monto_total' => $precio * $cantidad,
        'saldo_pendiente' => $precio * $cantidad,
        'estado' => true,
        'fecha_vencimiento' => now()->addDays(30),
    ]);

    return compact('compra', 'cartera', 'producto');
}

it('anula una compra sin abonos revirtiendo el stock y cerrando la cartera', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];
    $cartera = $data['cartera'];
    $producto = $data['producto'];

    $producto->refresh();
    $stockAntes = $producto->stockActual;

    $this->actingAs($user)
        ->post(route('compras.anular', $compra->id), ['motivo' => 'Compra con error de precio'])
        ->assertRedirect(route('compras.index'));

    $compra->refresh();
    $cartera->refresh();
    $producto->refresh();

    expect($compra->anulada)->toBeTrue();
    expect($compra->motivo_anulacion)->toBe('Compra con error de precio');
    expect($compra->fecha_anulacion)->not->toBeNull();
    expect($cartera->anulada)->toBeTrue();
    expect((float) $cartera->saldo_pendiente)->toBe(0.0);
    expect((float) $producto->stockActual)->toBe((float) ($stockAntes - 10));

    $mov = MovimientoStock::where('referencia_tipo', 'anulacion_compra')
        ->where('referencia_id', $compra->id)->first();
    expect($mov)->not->toBeNull();
    expect($mov->tipo)->toBe('ajuste');
});

it('no anula una compra que tiene abonos activos', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];
    $cartera = $data['cartera'];

    $cartera->abonos()->create([
        'monto' => 5000,
        'metodo_pago' => 'efectivo',
        'observacion' => 'Abono de prueba',
        'registrado_por' => $user->id,
        'anulado' => false,
    ]);

    $this->actingAs($user)
        ->post(route('compras.anular', $compra->id), ['motivo' => 'motivo valido'])
        ->assertRedirect();

    $cartera->refresh();
    expect($cartera->anulada)->toBeFalse();
});

it('no anula una compra ya anulada', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];
    $compra->update(['anulada' => true, 'fecha_anulacion' => now(), 'motivo_anulacion' => 'ya anulada']);

    $this->actingAs($user)
        ->post(route('compras.anular', $compra->id), ['motivo' => 'otro motivo'])
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('no anula una compra si el stock disponible es insuficiente', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];
    $producto = $data['producto'];

    // Se vendieron 8 unidades: solo quedan 2 de las 10 compradas.
    $producto->stockActual = 2;
    $producto->save();

    $this->actingAs($user)
        ->post(route('compras.anular', $compra->id), ['motivo' => 'motivo valido'])
        ->assertRedirect()
        ->assertSessionHas('error');

    $compra->refresh();
    expect($compra->anulada)->toBeFalse();
});

it('elimina una compra sin movimientos de stock', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];

    // Sin cartera y sin movimientos: eliminación física permitida.
    MovimientoStock::where('referencia_tipo', 'compra')->where('referencia_id', $compra->id)->delete();
    $compra->carteraProveedor->delete();

    $this->actingAs($user)
        ->delete(route('compras.destroy', $compra->id))
        ->assertRedirect(route('compras.index'));

    expect(Compra::find($compra->id))->toBeNull();
});

it('no elimina una compra que ya generó movimientos de stock', function () {
    $user = crearUser();
    $proveedor = crearProveedor($user);
    $producto = crearProducto($user, $proveedor, 50);
    $data = crearCompraCredito($user, $proveedor, $producto, 10, 10000);

    $compra = $data['compra'];

    $this->actingAs($user)
        ->delete(route('compras.destroy', $compra->id))
        ->assertRedirect(route('compras.index'))
        ->assertSessionHas('error');

    expect(Compra::find($compra->id))->not->toBeNull();
});
