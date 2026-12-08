<?php

use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\FacturaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * FacturaService y CompraService con sus Form Requests: validaciones de activos,
 * productos cargados una sola vez y plazo de crédito por cliente.
 */

function fsBase(User $u, int $stock = 10): array
{
    $proveedor = Proveedor::create(['nombre' => 'Proveedor S', 'nit' => '900-1', 'telefono' => '3000000000',
        'correo_electronico' => 'p@test.com', 'direccion' => 'Calle 1', 'estado' => 1, 'registrado_por' => $u->id]);
    $producto = Producto::create(['proveedor_id' => $proveedor->id, 'nombre' => 'Whey', 'precio_compra' => 8000,
        'precio_venta1' => 10000, 'precio_venta2' => 9500, 'stockActual' => $stock, 'stockMinimo' => 1, 'estado' => 1, 'registrado_por' => $u->id]);
    $cliente = Cliente::create(['nombre' => 'Cliente S', 'nombre_tienda' => 'Tienda S', 'nit' => '800-1', 'telefono' => '3000000001',
        'direccion' => 'Calle 2', 'correo_electronico' => 'c@test.com', 'estado' => 1, 'plazo_credito_dias' => 45, 'registrado_por' => $u->id]);

    return compact('proveedor', 'producto', 'cliente');
}

function fsCompra(Proveedor $p, array $lineas, string $modalidad = 'credito'): array
{
    return ['proveedor_id' => $p->id, 'fecha_compra' => now()->toDateString(), 'modalidad_pago' => $modalidad, 'detalles' => $lineas];
}

it('registra una compra a crédito: stock, kardex, último precio y cartera con el plazo por defecto (30 días)', function () {
    $u = User::factory()->create();
    ['proveedor' => $p, 'producto' => $prod] = fsBase($u);

    $this->actingAs($u)->post(route('compras.store'), fsCompra($p, [['producto_id' => $prod->id, 'cantidad' => 5, 'precio_unitario' => 8500]]))
        ->assertRedirect(route('compras.index'))->assertSessionHas('success');

    $compra = Compra::sole();
    expect((float) $compra->total_compra)->toBe(42500.0)
        ->and($prod->fresh()->stockActual)->toBe(15)
        ->and((float) $prod->fresh()->precio_compra)->toBe(8500.0)
        ->and(MovimientoStock::where('referencia_tipo', 'compra')->sole()->stock_despues)->toBe(15)
        ->and(CarteraProveedor::sole()->fecha_vencimiento->toDateString())->toBe(now()->addDays(30)->toDateString());
});

it('no registra compras con proveedor o productos inactivos', function () {
    $u = User::factory()->create();
    ['proveedor' => $p, 'producto' => $prod] = fsBase($u);
    $linea = [['producto_id' => $prod->id, 'cantidad' => 1, 'precio_unitario' => 8000]];

    $p->update(['estado' => 0]);
    $this->actingAs($u)->post(route('compras.store'), fsCompra($p, $linea))
        ->assertSessionHasErrors(['proveedor_id' => 'El proveedor seleccionado está inactivo.']);

    $p->update(['estado' => 1]);
    $prod->update(['estado' => 0]);
    $this->post(route('compras.store'), fsCompra($p, $linea))
        ->assertSessionHasErrors(['detalles.0.producto_id' => 'El producto Whey está inactivo.']);

    $this->post(route('compras.store'), fsCompra($p, [['producto_id' => 99999, 'cantidad' => 1, 'precio_unitario' => 1]]))
        ->assertSessionHasErrors('detalles.0.producto_id');

    expect(Compra::count())->toBe(0)->and($prod->fresh()->stockActual)->toBe(10);
});

it('la factura a crédito vence según el plazo del cliente y la de contado el mismo día', function () {
    $u = User::factory()->create();
    ['producto' => $prod, 'cliente' => $c] = fsBase($u);
    $datos = fn ($modalidad) => ['cliente_id' => $c->id, 'fecha' => now()->format('Y-m-d\TH:i'), 'modalidad_pago' => $modalidad,
        'detalles' => [['producto_id' => $prod->id, 'cantidad' => 1, 'precio_unitario' => 10000]]];

    $this->actingAs($u)->post(route('facturas.store'), $datos('credito'))->assertSessionHasNoErrors()->assertSessionHas('success');
    $this->post(route('facturas.store'), $datos('contado'))->assertSessionHasNoErrors();

    [$credito, $contado] = CarteraCliente::orderBy('id')->get();
    expect($credito->fecha_vencimiento->toDateString())->toBe(now()->addDays(45)->toDateString())
        ->and((float) $credito->saldo_pendiente)->toBe(10000.0)
        ->and($contado->fecha_vencimiento->toDateString())->toBe(now()->toDateString())
        ->and((float) $contado->saldo_pendiente)->toBe(0.0);
});

it('valida la factura cargando los productos una sola vez, sin importar cuántas líneas tenga', function () {
    $u = User::factory()->create();
    ['producto' => $prod, 'cliente' => $c] = fsBase($u, stock: 100);
    $lineas = array_fill(0, 8, ['producto_id' => $prod->id, 'cantidad' => 1, 'precio_unitario' => 9500]);

    $consultas = 0;
    DB::listen(function ($q) use (&$consultas) {
        if (preg_match('/^select .* from "productos"/i', $q->sql)) {
            $consultas++;
        }
    });

    $this->actingAs($u)->post(route('facturas.store'), ['cliente_id' => $c->id, 'fecha' => now()->format('Y-m-d\TH:i'),
        'modalidad_pago' => 'credito', 'detalles' => $lineas])->assertSessionHasNoErrors();

    // Una para validar y una para bloquear el stock (antes eran dos por línea).
    expect($consultas)->toBe(2)
        ->and($prod->fresh()->stockActual)->toBe(92)
        ->and(MovimientoStock::where('referencia_tipo', 'factura')->count())->toBe(8);
});

it('rechaza productos inexistentes o inactivos en la factura sin mover stock', function () {
    $u = User::factory()->create();
    ['producto' => $prod, 'cliente' => $c] = fsBase($u);
    $datos = fn ($id) => ['cliente_id' => $c->id, 'fecha' => now()->format('Y-m-d\TH:i'),
        'detalles' => [['producto_id' => $id, 'cantidad' => 1, 'precio_unitario' => 10000]]];

    $this->actingAs($u)->post(route('facturas.store'), $datos(99999))->assertSessionHasErrors('detalles.0.producto_id');
    $prod->update(['estado' => 0]);
    $this->post(route('facturas.store'), $datos($prod->id))
        ->assertSessionHasErrors(['detalles.0.producto_id' => 'Uno de los productos seleccionados está inactivo.']);

    expect(Factura::count())->toBe(0)->and($prod->fresh()->stockActual)->toBe(10);
});

it('FacturaService no deja el stock negativo y revierte todo si una línea no alcanza', function () {
    $u = User::factory()->create();
    ['producto' => $prod, 'cliente' => $c] = fsBase($u, stock: 3);
    $servicio = app(FacturaService::class);
    $consecutivo = DB::table('consecutivos')->where('clave', 'factura')->value('ultimo');
    $datos = ['cliente_id' => $c->id, 'vendedor_id' => null, 'fecha' => now()->toDateTimeString(), 'observaciones' => null,
        'descuento_general_tipo' => null, 'descuento_general_valor' => null, 'contado' => false,
        // Dos líneas del mismo producto: la segunda ve el stock ya descontado por la primera.
        'detalles' => [['producto_id' => $prod->id, 'cantidad' => 2, 'precio_unitario' => 10000],
            ['producto_id' => $prod->id, 'cantidad' => 2, 'precio_unitario' => 10000]]];

    expect(fn () => $servicio->crear($datos, $u->id))->toThrow(\App\Exceptions\ReglaNegocioException::class, 'No hay suficiente stock para: Whey');
    expect(Factura::count())->toBe(0)
        ->and($prod->fresh()->stockActual)->toBe(3)
        ->and(MovimientoStock::count())->toBe(0)
        // El número no se consume: la transacción se revirtió.
        ->and(DB::table('consecutivos')->where('clave', 'factura')->value('ultimo'))->toBe($consecutivo);
});

it('el plazo de crédito del cliente es obligatorio, entre 0 y 365 días, y se guarda', function () {
    $u = User::factory()->admin()->create();
    $base = ['nombre' => 'Nuevo', 'nombre_tienda' => 'T', 'tipo_persona' => 'Natural', 'regimen_tributario' => 'No responsable',
        'nit' => '111', 'estado' => 1];

    $this->actingAs($u)->post(route('clientes.store'), $base + ['plazo_credito_dias' => 400])->assertSessionHasErrors('plazo_credito_dias');
    $this->post(route('clientes.store'), $base)->assertSessionHasErrors('plazo_credito_dias');
    $this->flushSession();
    // Sin teléfono, dirección ni correo: son opcionales.
    $this->post(route('clientes.store'), $base + ['plazo_credito_dias' => 15])->assertSessionHasNoErrors();

    $cliente = Cliente::sole();
    expect($cliente->plazo_credito_dias)->toBe(15);

    $this->flushSession();
    $this->put(route('clientes.update', $cliente), $base + ['plazo_credito_dias' => 60])->assertSessionHasNoErrors();
    expect($cliente->fresh()->plazo_credito_dias)->toBe(60);
});

it('la compra a crédito vence según el plazo del proveedor', function () {
    $u = User::factory()->create();
    ['proveedor' => $p, 'producto' => $prod] = fsBase($u);
    $p->update(['plazo_credito_dias' => 60]);

    $this->actingAs($u)->post(route('compras.store'), fsCompra($p, [['producto_id' => $prod->id, 'cantidad' => 1, 'precio_unitario' => 8000]]))
        ->assertSessionHasNoErrors();
    $this->post(route('compras.store'), fsCompra($p, [['producto_id' => $prod->id, 'cantidad' => 1, 'precio_unitario' => 8000]], 'contado'))
        ->assertSessionHasNoErrors();

    [$credito, $contado] = CarteraProveedor::orderBy('id')->get();
    expect($credito->fecha_vencimiento->toDateString())->toBe(now()->addDays(60)->toDateString())
        ->and($contado->fecha_vencimiento->toDateString())->toBe(now()->toDateString());
});

it('el plazo de crédito del proveedor es obligatorio, entre 0 y 365 días, y se guarda', function () {
    $u = User::factory()->admin()->create();
    $base = ['nombre' => 'Distribuidora', 'tipo_persona' => 'Jurídica', 'regimen_tributario' => 'Responsable de IVA', 'nit' => '900123', 'estado' => 1];

    $this->actingAs($u)->post(route('proveedores.store'), $base + ['plazo_credito_dias' => -1])->assertSessionHasErrors('plazo_credito_dias');
    $this->flushSession();
    $this->post(route('proveedores.store'), $base)->assertSessionHasErrors('plazo_credito_dias');
    $this->flushSession();
    $this->post(route('proveedores.store'), $base + ['plazo_credito_dias' => 0])->assertSessionHasNoErrors();

    $proveedor = Proveedor::sole();
    expect($proveedor->plazo_credito_dias)->toBe(0);

    $this->put(route('proveedores.update', $proveedor), $base + ['plazo_credito_dias' => 45])->assertSessionHasNoErrors();
    expect($proveedor->fresh()->plazo_credito_dias)->toBe(45);
    $this->get(route('proveedores.show', $proveedor))->assertOk()->assertSee('45 días');
});
