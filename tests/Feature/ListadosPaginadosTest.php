<?php

use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Listados paginados en el servidor, filtros en SQL, indicadores con COUNT/SUM y
 * exportaciones con todos los registros del filtro.
 */

function lpProveedor(User $u, string $nombre = 'Proveedor Uno', int $estado = 1): Proveedor
{
    return Proveedor::create(['nombre' => $nombre, 'nit' => uniqid(), 'telefono' => '3000000000', 'correo_electronico' => 'p@test.com',
        'direccion' => 'Calle 1', 'estado' => $estado, 'registrado_por' => $u->id]);
}

function lpCliente(User $u, string $nombre = 'Cliente Uno', int $estado = 1): Cliente
{
    return Cliente::create(['nombre' => $nombre, 'nombre_tienda' => 'Tienda '.$nombre, 'nit' => uniqid(), 'telefono' => '3000000001',
        'direccion' => 'Calle 2', 'correo_electronico' => 'c@test.com', 'estado' => $estado, 'registrado_por' => $u->id]);
}

function lpFactura(User $u, Cliente $c, float $total, float $saldo, bool $anulada = false, ?string $fecha = null): Factura
{
    $f = Factura::create(['numero' => (int) Factura::max('numero') + 1, 'cliente_id' => $c->id, 'fecha' => $fecha ?? now(),
        'total' => $total, 'estado' => $saldo > 0 ? 0 : 1, 'registrado_por' => $u->id]);
    $f->anulada = $anulada;
    $f->save();
    CarteraCliente::create(['factura_id' => $f->id, 'monto_total' => $total, 'saldo_pendiente' => $anulada ? 0 : $saldo,
        'estado' => $saldo > 0, 'anulada' => $anulada, 'fecha_vencimiento' => now()->subDays(5)]);

    return $f;
}

function lpCompra(User $u, Proveedor $p, float $total, float $saldo, bool $anulada = false): Compra
{
    $c = Compra::create(['proveedor_id' => $p->id, 'fecha_compra' => now()->toDateString(), 'total_compra' => $total,
        'estado' => $saldo > 0 ? 0 : 1, 'anulada' => $anulada, 'registrado_por' => $u->id]);
    CarteraProveedor::create(['compra_id' => $c->id, 'monto_total' => $total, 'saldo_pendiente' => $anulada ? 0 : $saldo,
        'estado' => $saldo > 0, 'anulada' => $anulada, 'fecha_vencimiento' => now()->addDays(30)]);

    return $c;
}

it('pagina el listado de facturas en el servidor y calcula los indicadores de todas', function () {
    $u = User::factory()->admin()->create();
    $c = lpCliente($u);
    for ($i = 0; $i < 27; $i++) {
        lpFactura($u, $c, 1000, $i % 2 ? 1000 : 0);
    }
    lpFactura($u, $c, 5000, 0, anulada: true);

    $res = $this->actingAs($u)->get(route('facturas.index'))->assertOk();
    $facturas = $res->viewData('facturas');

    expect($facturas->count())->toBe(25)
        ->and($facturas->total())->toBe(28)
        ->and($res->viewData('indicadores'))->toBe(['total' => 28, 'pagadas' => 14, 'pendientes' => 13, 'monto' => 27000.0]);
    $res->assertSee('Mostrando <strong>1–25</strong>', false);

    // La página 2 trae el resto; la primera es la más reciente.
    expect($this->get(route('facturas.index', ['page' => 2]))->viewData('facturas')->count())->toBe(3)
        ->and($facturas->first()->numero)->toBe(28);
});

it('filtra compras por estado y búsqueda en SQL y exporta todo el filtro', function () {
    $u = User::factory()->admin()->create();
    $a = lpProveedor($u, 'Distribuidora Andina');
    $b = lpProveedor($u, 'Bodega Norte');
    lpCompra($u, $a, 1000, 1000);         // pendiente
    lpCompra($u, $a, 2000, 500);          // parcial
    lpCompra($u, $b, 3000, 0);            // pagada
    lpCompra($u, $b, 4000, 0, anulada: true);
    for ($i = 0; $i < 30; $i++) {
        lpCompra($u, $b, 10, 0);
    }

    $this->actingAs($u);
    $ids = fn ($filtros) => $this->get(route('compras.index', $filtros))->assertOk()->viewData('compras')->total();

    expect($ids(['estado' => 'pendiente']))->toBe(1)
        ->and($ids(['estado' => 'parcial']))->toBe(1)
        ->and($ids(['estado' => 'anulada']))->toBe(1)
        ->and($ids(['estado' => 'pagada']))->toBe(31)
        ->and($ids(['q' => 'andina']))->toBe(2);

    expect($this->get(route('compras.index'))->viewData('indicadores'))
        ->toMatchArray(['total' => 34, 'pagadas' => 31, 'pendientes' => 2]);

    // El Excel trae los 31 registros del filtro, no solo la página de 25.
    $excel = $this->get(route('compras.index', ['estado' => 'pagada', 'exportar' => 'excel']))->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $ruta = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($ruta, $excel->getContent());
    $zip = new ZipArchive;
    $zip->open($ruta);
    $hoja = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    expect(substr_count($hoja, '>Pagado<'))->toBe(31);

    $this->get(route('compras.index', ['exportar' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('filtra la cartera por estado, vencida y tercero', function () {
    $u = User::factory()->admin()->create();
    $ana = lpCliente($u, 'Ana Ruiz');
    $beto = lpCliente($u, 'Beto Díaz');
    lpFactura($u, $ana, 1000, 1000);
    lpFactura($u, $ana, 1000, 400);
    lpFactura($u, $beto, 1000, 0);
    lpFactura($u, $beto, 1000, 0, anulada: true);

    $this->actingAs($u);
    $total = fn ($f) => $this->get(route('carteraClientes.index', $f))->assertOk()->viewData('cartera_clientes')->total();

    expect($total(['estado' => 'pendiente']))->toBe(1)
        ->and($total(['estado' => 'parcial']))->toBe(1)
        ->and($total(['estado' => 'pagado']))->toBe(1)
        ->and($total(['estado' => 'anulada']))->toBe(1)
        ->and($total(['estado' => 'vencida']))->toBe(2)
        ->and($total(['q' => 'beto']))->toBe(2);

    expect($this->get(route('carteraClientes.index'))->viewData('indicadores'))
        ->toBe(['total' => 4, 'pendientes' => 1, 'parciales' => 1, 'saldo' => 1400.0]);

    $p = lpProveedor($u);
    lpCompra($u, $p, 1000, 1000);
    expect($this->get(route('carteraProveedores.index', ['estado' => 'pendiente']))->viewData('cartera_proveedores')->total())->toBe(1);
    $this->get(route('carteraProveedores.index', ['exportar' => 'excel']))->assertOk();
});

it('busca clientes y productos y filtra por estado y stock bajo', function () {
    $u = User::factory()->admin()->create();
    lpCliente($u, 'Carla Pérez');
    lpCliente($u, 'Daniel Gómez', estado: 0);
    $p = lpProveedor($u, 'Nutri SAS');
    Producto::create(['proveedor_id' => $p->id, 'nombre' => 'Proteína', 'precio_compra' => 1, 'precio_venta1' => 2,
        'stockActual' => 1, 'stockMinimo' => 5, 'estado' => 1, 'registrado_por' => $u->id]);
    Producto::create(['proveedor_id' => $p->id, 'nombre' => 'Creatina', 'precio_compra' => 1, 'precio_venta1' => 2,
        'stockActual' => 50, 'stockMinimo' => 5, 'estado' => 0, 'registrado_por' => $u->id]);

    $this->actingAs($u);
    expect($this->get(route('clientes.index', ['q' => 'carla']))->viewData('clientes')->total())->toBe(1)
        ->and($this->get(route('clientes.index', ['estado' => 'inactivo']))->viewData('clientes')->total())->toBe(1)
        ->and($this->get(route('productos.index', ['stock_bajo' => 1]))->viewData('productos')->total())->toBe(1)
        ->and($this->get(route('productos.index', ['q' => 'nutri']))->viewData('productos')->total())->toBe(2)
        ->and($this->get(route('productos.index'))->viewData('indicadores'))
        ->toBe(['total' => 2, 'activos' => 1, 'stockBajo' => 1, 'inactivos' => 1]);

    $this->get(route('clientes.index', ['exportar' => 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->get(route('productos.index', ['exportar' => 'excel']))->assertOk();
});

it('un filtro inválido vuelve al listado sin filtros', function () {
    $u = User::factory()->admin()->create();

    $this->actingAs($u)->get(route('compras.index', ['estado' => 'xx']))
        ->assertRedirect(route('compras.index'))->assertSessionHasErrors('estado');
    $this->get(route('carteraClientes.index', ['vence_desde' => '2026-05-10', 'vence_hasta' => '2026-05-01']))
        ->assertRedirect(route('carteraClientes.index'))->assertSessionHasErrors('vence_hasta');
    $this->get(route('productos.index', ['exportar' => 'word']))->assertSessionHasErrors('exportar');
});
