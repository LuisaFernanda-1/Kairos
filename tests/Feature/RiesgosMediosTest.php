<?php

use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\DetalleFactura;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Arreglos de los riesgos medios de la auditoría contable.
 */

function medioBase(User $user): array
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
        'nombre' => 'Proteína',
        'precio_compra' => 8000,
        'precio_venta1' => 10000,
        'precio_venta2' => 9500,
        'precio_venta3' => null,
        'stockActual' => 10,
        'stockMinimo' => 1,
        'estado' => 1,
        'registrado_por' => $user->id,
    ]);

    $cliente = Cliente::create([
        'nombre' => 'Cliente Test',
        'telefono' => '3000000001',
        'direccion' => 'Calle 2',
        'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com',
        'estado' => 1,
        'registrado_por' => $user->id,
    ]);

    return compact('proveedor', 'producto', 'cliente');
}

function medioFactura(Cliente $cliente, Producto $producto, $cantidad, $precio): array
{
    return [
        'cliente_id' => $cliente->id,
        'fecha' => now()->toDateString(),
        'modalidad_pago' => 'credito',
        'detalles' => [['producto_id' => $producto->id, 'cantidad' => $cantidad, 'precio_unitario' => $precio]],
    ];
}

// ---------- 7. Cantidades enteras ----------

it('no acepta cantidades con decimales en facturas ni en compras', function () {
    $user = User::factory()->create();
    ['proveedor' => $proveedor, 'producto' => $producto, 'cliente' => $cliente] = medioBase($user);

    $this->actingAs($user)
        ->post(route('facturas.store'), medioFactura($cliente, $producto, 1.5, 10000))
        ->assertSessionHasErrors('detalles.0.cantidad');

    $this->post(route('compras.store'), [
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now()->toDateString(),
        'modalidad_pago' => 'credito',
        'detalles' => [['producto_id' => $producto->id, 'cantidad' => 2.5, 'precio_unitario' => 8000]],
    ])->assertSessionHasErrors('detalles.0.cantidad');

    expect(Factura::count())->toBe(0)
        ->and(Compra::count())->toBe(0)
        ->and($producto->fresh()->stockActual)->toBe(10);
});

// ---------- 8. Precio de venta ----------

it('solo acepta precios de venta de la lista del producto', function () {
    $user = User::factory()->create();
    ['producto' => $producto, 'cliente' => $cliente] = medioBase($user);

    $this->actingAs($user)
        ->post(route('facturas.store'), medioFactura($cliente, $producto, 1, 100))
        ->assertSessionHasErrors('detalles.0.precio_unitario');
    expect(Factura::count())->toBe(0);

    // Precio 2 es válido.
    $this->post(route('facturas.store'), medioFactura($cliente, $producto, 2, 9500))
        ->assertSessionHasNoErrors();

    $factura = Factura::firstOrFail();
    expect((float) $factura->total)->toBe(19000.0)
        ->and($producto->fresh()->stockActual)->toBe(8);
});

// ---------- 9. Formato de precios de producto ----------

it('interpreta los precios en formato colombiano y rechaza los ambiguos', function () {
    $admin = User::factory()->admin()->create();
    ['proveedor' => $proveedor] = medioBase($admin);
    $base = ['stockActual' => 0, 'stockMinimo' => 1, 'proveedor_id' => $proveedor->id, 'estado' => 1, 'precio_compra' => '10.000'];

    $this->actingAs($admin)
        ->post(route('productos.store'), $base + ['nombre' => 'Ambiguo', 'precio_venta1' => '1500.50'])
        ->assertSessionHasErrors('precio_venta1');

    // Sin precio_venta2/3 en la petición ya no da error 500.
    $this->post(route('productos.store'), $base + ['nombre' => 'Correcto', 'precio_venta1' => '15.000,50'])
        ->assertSessionHasNoErrors();

    $producto = Producto::where('nombre', 'Correcto')->firstOrFail();
    expect((float) $producto->precio_venta1)->toBe(15000.5)
        ->and((float) $producto->precio_compra)->toBe(10000.0)
        ->and($producto->precio_venta2)->toBeNull()
        ->and(Producto::where('nombre', 'Ambiguo')->exists())->toBeFalse();
});

// ---------- 10. Kardex al eliminar productos ----------

it('no elimina un producto con kardex y la base de datos tampoco lo permite', function () {
    $admin = User::factory()->admin()->create();
    ['producto' => $producto] = medioBase($admin);
    MovimientoStock::create([
        'producto_id' => $producto->id,
        'tipo' => 'entrada',
        'cantidad' => 10,
        'stock_antes' => 0,
        'stock_despues' => 10,
        'referencia_tipo' => 'inventario_inicial',
        'registrado_por' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('productos.destroy', $producto))
        ->assertSessionHasErrors();

    expect(Producto::find($producto->id))->not->toBeNull()
        ->and(MovimientoStock::count())->toBe(1);

    // Aunque alguien lo intente directamente, la llave foránea lo impide.
    expect(fn () => $producto->delete())->toThrow(QueryException::class);
    expect(MovimientoStock::count())->toBe(1);
});

it('sí elimina un producto sin movimientos ni ventas', function () {
    $admin = User::factory()->admin()->create();
    ['producto' => $producto] = medioBase($admin);

    $this->actingAs($admin)
        ->delete(route('productos.destroy', $producto))
        ->assertSessionHas('successMsg');

    expect(Producto::find($producto->id))->toBeNull();
});

// ---------- 11. Mensajes visibles ----------

it('muestra los mensajes con clave success y error', function () {
    $user = User::factory()->create();
    medioBase($user);

    $this->actingAs($user)->withSession(['error' => 'Mensaje de error visible'])
        ->get(route('proveedores.index'))
        ->assertSee('Advertencia -')
        ->assertSee('Mensaje de error visible');

    $this->withSession(['success' => 'Proveedor guardado'])
        ->get(route('proveedores.index'))
        ->assertSee('Éxito -')
        ->assertSee('Proveedor guardado');
});

it('el error al anular una compra con abonos se ve en el detalle de la compra', function () {
    $admin = User::factory()->admin()->create();
    ['proveedor' => $proveedor] = medioBase($admin);
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now(),
        'total_compra' => 1000,
        'estado' => 0,
        'registrado_por' => $admin->id,
    ]);
    $cartera = \App\Models\CarteraProveedor::create([
        'compra_id' => $compra->id, 'monto_total' => 1000, 'saldo_pendiente' => 500, 'estado' => true,
    ]);
    Abono::create([
        'carterable_type' => \App\Models\CarteraProveedor::class, 'carterable_id' => $cartera->id,
        'monto' => 500, 'metodo_pago' => 'efectivo', 'registrado_por' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->from(route('compras.show', $compra))
        ->followingRedirects()
        ->post(route('compras.anular', $compra->id), ['motivo' => 'motivo valido'])
        ->assertSee('Anúlalos primero desde Cartera de Proveedores')
        ->assertDontSee('&lt;a href', false);
});

// ---------- 12. Total neto de las líneas ----------

it('totalNeto entiende los dos significados de subtotal', function () {
    $facturaNueva = new DetalleFactura(['subtotal' => 11900, 'base_gravable' => 10000, 'iva_linea' => 1900]);
    $facturaAntigua = new DetalleFactura(['subtotal' => 23333]);
    $compraConDescuento = new DetalleCompra(['subtotal' => 10000, 'base_gravable' => 7563.03, 'iva_linea' => 1436.97]);
    $compraAntigua = new DetalleCompra(['subtotal' => 5000]);

    expect($facturaNueva->totalNeto())->toBe(11900.0)
        ->and($facturaAntigua->totalNeto())->toBe(27766.27)
        ->and($compraConDescuento->totalNeto())->toBe(9000.0)
        ->and($compraAntigua->totalNeto())->toBe(5000.0);
});

// ---------- 13. Edición de documentos ----------

it('no hay pantallas de edición rotas ni edición de compras', function () {
    $user = User::factory()->create();
    ['proveedor' => $proveedor, 'cliente' => $cliente] = medioBase($user);
    $factura = Factura::create(['cliente_id' => $cliente->id, 'fecha' => now(), 'total' => 1000, 'estado' => 0, 'registrado_por' => $user->id]);
    $compra = Compra::create(['proveedor_id' => $proveedor->id, 'fecha_compra' => now(), 'total_compra' => 1000, 'estado' => 0, 'registrado_por' => $user->id]);

    $this->actingAs($user);
    $this->get('/facturas/'.$factura->id.'/edit')->assertNotFound();
    $this->get('/compras/'.$compra->id.'/edit')->assertNotFound();
    $this->put('/compras/'.$compra->id, [])->assertStatus(405);
});

it('no permite cambiar el cliente de una factura con pagos ni modificar una anulada', function () {
    $admin = User::factory()->admin()->create();
    ['cliente' => $cliente] = medioBase($admin);
    $otro = Cliente::create([
        'nombre' => 'Otro Cliente', 'telefono' => '3000000002', 'direccion' => 'Calle 3',
        'nit' => '111111-1', 'correo_electronico' => 'otro@test.com', 'estado' => 1, 'registrado_por' => $admin->id,
    ]);
    $factura = Factura::create(['cliente_id' => $cliente->id, 'fecha' => now(), 'total' => 1000, 'estado' => 0, 'registrado_por' => $admin->id]);
    $cartera = CarteraCliente::create(['factura_id' => $factura->id, 'monto_total' => 1000, 'saldo_pendiente' => 1000, 'estado' => true]);

    $this->actingAs($admin);

    // Sin pagos: se puede corregir el cliente.
    $this->put(route('facturas.update', $factura), ['cliente_id' => $otro->id, 'fecha' => now()->toDateString()])
        ->assertSessionHasNoErrors();
    expect($factura->fresh()->cliente_id)->toBe($otro->id);

    // Con un pago (aunque esté anulado): ya no.
    Abono::create([
        'carterable_type' => CarteraCliente::class, 'carterable_id' => $cartera->id,
        'monto' => 100, 'metodo_pago' => 'efectivo', 'registrado_por' => $admin->id, 'anulado' => true,
    ]);
    $this->put(route('facturas.update', $factura), ['cliente_id' => $cliente->id, 'fecha' => now()->toDateString()])
        ->assertSessionHasErrors();
    expect($factura->fresh()->cliente_id)->toBe($otro->id);

    // Las observaciones sí se pueden corregir.
    $this->put(route('facturas.update', $factura), ['cliente_id' => $otro->id, 'fecha' => now()->toDateString(), 'observaciones' => 'Corregida'])
        ->assertSessionHasNoErrors();
    expect($factura->fresh()->observaciones)->toBe('Corregida');

    // Anulada: nada.
    $factura->forceFill(['anulada' => true])->save();
    $this->put(route('facturas.update', $factura), ['cliente_id' => $otro->id, 'fecha' => now()->toDateString(), 'observaciones' => 'Otra'])
        ->assertSessionHasErrors();
    expect($factura->fresh()->observaciones)->toBe('Corregida');
});
