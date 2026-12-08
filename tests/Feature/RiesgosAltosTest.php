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

/*
 * Arreglos de los riesgos altos de la auditoría contable:
 * permisos por rol, stock sin kardex, pagos duplicados y ventas con stock insuficiente.
 */

function riesgoBase(User $user, int $stock = 10): array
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
        'precio_compra' => 8000,
        'precio_venta1' => 10000,
        'stockActual' => $stock,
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

function riesgoFacturaCredito(User $user, Cliente $cliente, float $total = 50000): Factura
{
    $factura = Factura::create([
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'total' => $total,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);

    CarteraCliente::create([
        'factura_id' => $factura->id,
        'monto_total' => $total,
        'saldo_pendiente' => $total,
        'estado' => true,
    ]);

    return $factura;
}

// ---------- Permisos ----------

it('un usuario sin rol admin no puede eliminar, anular ni cambiar estados', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    ['proveedor' => $proveedor, 'producto' => $producto, 'cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);
    $abono = Abono::create([
        'carterable_type' => CarteraCliente::class,
        'carterable_id' => $factura->carteraCliente->id,
        'monto' => 1000,
        'metodo_pago' => 'efectivo',
        'registrado_por' => $admin->id,
    ]);
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now(),
        'total_compra' => 1000,
        'estado' => 0,
        'registrado_por' => $admin->id,
    ]);

    $this->actingAs($usuario);

    $this->delete(route('productos.destroy', $producto))->assertForbidden();
    $this->delete(route('clientes.destroy', $cliente))->assertForbidden();
    $this->delete(route('proveedores.destroy', $proveedor))->assertForbidden();
    $this->delete(route('compras.destroy', $compra))->assertForbidden();
    $this->post(route('facturas.anular', $factura->id), ['motivo' => 'intento'])->assertForbidden();
    $this->post(route('compras.anular', $compra->id), ['motivo' => 'intento'])->assertForbidden();
    $this->delete(route('carteraClientes.abono.anular', [$factura->carteraCliente->id, $abono->id]))->assertForbidden();
    $this->post(route('productos.ajustarStock', $producto), ['nuevo_stock' => 99, 'motivo' => 'intento'])->assertForbidden();

    foreach (['cambioestadoproducto', 'cambioestadocliente', 'cambioestadoproveedor', 'cambioestadovendedor',
        'cambioestadofactura', 'cambioestadocompra', 'cambioestadocarteraproveedor'] as $ruta) {
        $this->postJson(route($ruta), ['id' => 1, 'estado' => 0])->assertForbidden();
    }

    expect(Producto::find($producto->id))->not->toBeNull()
        ->and($factura->fresh()->anulada)->toBeFalse()
        ->and($abono->fresh()->anulado)->toBeFalse()
        ->and($producto->fresh()->stockActual)->toBe(10);
});

it('un usuario sin rol admin sí puede facturar y registrar pagos', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    ['cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);

    $this->actingAs($usuario)
        ->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo', 'monto' => 1000])
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->post(route('carteraClientes.abono', $factura->carteraCliente->id), ['monto' => 1000, 'metodo_pago' => 'efectivo'])
        ->assertSessionHasNoErrors();

    expect(Abono::count())->toBe(2);
});

it('la interfaz oculta eliminar, anular y los interruptores a quien no es admin', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    ['cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);

    $this->actingAs($usuario);

    $productos = $this->get(route('productos.index'))->assertOk()->getContent();
    expect($productos)->not->toContain('btn-eliminar"')
        ->and($productos)->toMatch('/class="toggle-class"[^>]*disabled/s');

    $facturas = $this->get(route('facturas.index'))->assertOk()->getContent();
    expect($facturas)->not->toContain('modalAnularFacturaAbrir('.$factura->id.',');

    $this->actingAs($admin);
    expect($this->get(route('productos.index'))->getContent())->toContain('btn-eliminar"');
    expect($this->get(route('facturas.index'))->getContent())->toContain('modalAnularFacturaAbrir('.$factura->id.',');
});

// ---------- Stock y kardex ----------

it('editar un producto no cambia el stock', function () {
    $admin = User::factory()->admin()->create();
    ['proveedor' => $proveedor, 'producto' => $producto] = riesgoBase($admin);

    $this->actingAs($admin)
        ->put(route('productos.update', $producto->id), [
            'nombre' => 'Producto editado',
            'precio_venta1' => '10.000',
            'precio_venta2' => '',
            'precio_venta3' => '',
            'stockMinimo' => 2,
            'stockActual' => 999,
            'proveedor_id' => $proveedor->id,
            'estado' => 1,
        ])
        ->assertSessionHasNoErrors();

    $producto->refresh();
    expect($producto->nombre)->toBe('Producto editado')
        ->and($producto->stockActual)->toBe(10)
        ->and(MovimientoStock::count())->toBe(0);
});

it('crear un producto con stock inicial lo registra en el kardex y no acepta stock negativo', function () {
    $admin = User::factory()->admin()->create();
    ['proveedor' => $proveedor] = riesgoBase($admin);
    $datos = [
        'nombre' => 'Nuevo',
        'precio_compra' => '5.000',
        'precio_venta1' => '8.000',
        'precio_venta2' => '',
        'precio_venta3' => '',
        'stockMinimo' => 1,
        'proveedor_id' => $proveedor->id,
        'estado' => 1,
    ];

    $this->actingAs($admin)
        ->post(route('productos.store'), $datos + ['stockActual' => -5])
        ->assertSessionHasErrors('stockActual');

    $this->post(route('productos.store'), $datos + ['stockActual' => 12])->assertSessionHasNoErrors();

    $producto = Producto::where('nombre', 'Nuevo')->firstOrFail();
    $mov = MovimientoStock::where('producto_id', $producto->id)->firstOrFail();

    expect($producto->stockActual)->toBe(12)
        ->and($mov->tipo)->toBe('entrada')
        ->and($mov->referencia_tipo)->toBe('inventario_inicial')
        ->and((float) $mov->stock_despues)->toBe(12.0);
});

it('el ajuste de inventario deja un movimiento con el motivo en el kardex', function () {
    $admin = User::factory()->admin()->create();
    ['producto' => $producto] = riesgoBase($admin);

    $this->actingAs($admin)
        ->post(route('productos.ajustarStock', $producto), ['nuevo_stock' => 7, 'motivo' => 'Conteo físico'])
        ->assertRedirect(route('productos.edit', $producto->id))
        ->assertSessionHas('successMsg');

    $mov = MovimientoStock::firstOrFail();
    expect($producto->fresh()->stockActual)->toBe(7)
        ->and($mov->tipo)->toBe('ajuste')
        ->and((float) $mov->cantidad)->toBe(3.0)
        ->and((float) $mov->stock_antes)->toBe(10.0)
        ->and((float) $mov->stock_despues)->toBe(7.0)
        ->and($mov->observaciones)->toContain('Conteo físico')
        ->and($mov->registrado_por)->toBe($admin->id);

    // Sin cambio no hay movimiento.
    $this->post(route('productos.ajustarStock', $producto), ['nuevo_stock' => 7, 'motivo' => 'Otra vez'])
        ->assertSessionHasErrors('nuevo_stock');
    expect(MovimientoStock::count())->toBe(1);
});

it('no vende más stock del disponible aunque el producto se repita en varias líneas', function () {
    $admin = User::factory()->admin()->create();
    ['producto' => $producto, 'cliente' => $cliente] = riesgoBase($admin, stock: 5);

    $this->actingAs($admin)->post(route('facturas.store'), [
        'cliente_id' => $cliente->id,
        'fecha' => now()->toDateString(),
        'modalidad_pago' => 'credito',
        'detalles' => [
            ['producto_id' => $producto->id, 'cantidad' => 3, 'precio_unitario' => 10000],
            ['producto_id' => $producto->id, 'cantidad' => 3, 'precio_unitario' => 10000],
        ],
    ])->assertSessionHas('error');

    expect($producto->fresh()->stockActual)->toBe(5)
        ->and(Factura::count())->toBe(0)
        ->and(MovimientoStock::count())->toBe(0);
});

// ---------- Pagos duplicados ----------

it('el mismo pago enviado dos veces desde Facturación registra un solo abono', function () {
    $admin = User::factory()->admin()->create();
    ['cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);
    $datos = ['metodo_pago' => 'efectivo', 'monto' => 20000, 'clave_envio' => 'clave-de-prueba-1'];

    $this->actingAs($admin)->postJson(route('facturas.pagar', $factura->id), $datos)
        ->assertOk()->assertJson(['success' => true]);

    $this->postJson(route('facturas.pagar', $factura->id), $datos)
        ->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'ya había sido registrado'));

    expect(Abono::count())->toBe(1)
        ->and((float) $factura->carteraCliente->fresh()->saldo_pendiente)->toBe(30000.0);

    // Otro pago (otra clave) sí se registra.
    $this->postJson(route('facturas.pagar', $factura->id), ['clave_envio' => 'clave-de-prueba-2'] + $datos)->assertOk();
    expect(Abono::count())->toBe(2);
});

it('el mismo pago enviado dos veces desde Compras registra un solo abono', function () {
    $admin = User::factory()->admin()->create();
    ['proveedor' => $proveedor] = riesgoBase($admin);
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now(),
        'total_compra' => 40000,
        'estado' => 0,
        'registrado_por' => $admin->id,
    ]);
    CarteraProveedor::create([
        'compra_id' => $compra->id,
        'monto_total' => 40000,
        'saldo_pendiente' => 40000,
        'estado' => true,
    ]);
    $datos = ['metodo_pago' => 'transferencia', 'clave_envio' => 'clave-compra-1'];

    $this->actingAs($admin)->postJson(route('compras.pagar', $compra->id), $datos)->assertOk();
    $this->postJson(route('compras.pagar', $compra->id), $datos)->assertOk();

    expect(Abono::count())->toBe(1)
        ->and((float) $compra->carteraProveedor->fresh()->saldo_pendiente)->toBe(0.0);
});

it('el mismo abono enviado dos veces desde Cartera registra uno solo', function () {
    $admin = User::factory()->admin()->create();
    ['cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);
    $cartera = $factura->carteraCliente;
    $datos = ['monto' => 5000, 'metodo_pago' => 'efectivo', 'clave_envio' => 'clave-cartera-1'];

    $this->actingAs($admin)->post(route('carteraClientes.abono', $cartera->id), $datos)->assertSessionHasNoErrors();
    $this->post(route('carteraClientes.abono', $cartera->id), $datos)
        ->assertRedirect(route('carteraClientes.show', $cartera->id))
        ->assertSessionHas('successMsg', 'Este abono ya había sido registrado. No se registró de nuevo.');

    expect(Abono::count())->toBe(1)
        ->and((float) $cartera->fresh()->saldo_pendiente)->toBe(45000.0);
});

it('una factura anulada no admite pagos ni cambios de estado', function () {
    $admin = User::factory()->admin()->create();
    ['cliente' => $cliente] = riesgoBase($admin);
    $factura = riesgoFacturaCredito($admin, $cliente);

    $this->actingAs($admin)->post(route('facturas.anular', $factura->id), ['motivo' => 'Error de digitación']);

    $this->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo'])->assertStatus(422);
    $this->postJson(route('cambioestadofactura'), ['id' => $factura->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'anulada'));

    expect(Abono::count())->toBe(0)
        ->and((int) $factura->fresh()->estado)->toBe(0);
});
