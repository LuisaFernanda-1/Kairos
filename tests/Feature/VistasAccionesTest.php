<?php

use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function vistasCliente(User $user): Cliente
{
    return Cliente::create([
        'nombre' => 'Cliente Vista',
        'telefono' => '3000000001',
        'direccion' => 'Calle 2',
        'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com',
        'estado' => 1,
        'registrado_por' => $user->id,
    ]);
}

function vistasFactura(User $user, Cliente $cliente, float $saldo, ?float $abono = null, ?string $observacion = null): Factura
{
    $factura = Factura::create([
        'cliente_id' => $cliente->id,
        'fecha' => now(),
        'total' => 50000,
        'estado' => $saldo > 0 ? 0 : 1,
        'registrado_por' => $user->id,
    ]);

    $cartera = CarteraCliente::create([
        'factura_id' => $factura->id,
        'monto_total' => 50000,
        'saldo_pendiente' => $saldo,
        'estado' => $saldo > 0,
    ]);

    if ($abono) {
        Abono::create([
            'carterable_type' => CarteraCliente::class,
            'carterable_id' => $cartera->id,
            'monto' => $abono,
            'metodo_pago' => 'transferencia',
            'observacion' => $observacion,
            'registrado_por' => $user->id,
        ]);
    }

    return $factura;
}

it('facturas: acciones alineadas, número #0000, columna saldo y sin anular si hay abonos', function () {
    $user = User::factory()->admin()->create();
    $cliente = vistasCliente($user);

    $sinAbonos = vistasFactura($user, $cliente, saldo: 50000);
    $conAbono = vistasFactura($user, $cliente, saldo: 0, abono: 50000);

    $html = $this->actingAs($user)->get(route('facturas.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('>'.$sinAbonos->numero_formateado.'<')
        ->toContain('#000'.$sinAbonos->id)
        ->toContain('class="col-acciones" style="--acciones:4;"')
        // Paginación en el servidor: DataTables no pagina ni ordena.
        ->toContain('paging: false')
        // Columna Saldo con color según el valor.
        ->toContain('saldo-cell saldo-positivo')
        ->toContain('saldo-cell saldo-cero')
        // La factura con abonos activos no puede anularse: ni botón ni formulario.
        ->toContain('id="anular-form-'.$sinAbonos->id.'"')
        ->not->toContain('id="anular-form-'.$conAbono->id.'"')
        ->not->toContain('modalAnularFacturaAbrir('.$conAbono->id.',');

    // La pagada reserva el espacio de Abonar y de Anular.
    expect(substr_count($html, 'btn-slot-vacio" aria-hidden="true"'))->toBe(2);
});

it('compras: cinco posiciones fijas y la anulada solo muestra Ver e Imprimir', function () {
    $user = User::factory()->admin()->create();
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Vista',
        'nit' => '123456-7',
        'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com',
        'direccion' => 'Calle 1',
        'registrado_por' => $user->id,
    ]);

    $anulada = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now(),
        'total_compra' => 50000,
        'estado' => 0,
        'anulada' => true,
        'registrado_por' => $user->id,
    ]);
    CarteraProveedor::create([
        'compra_id' => $anulada->id,
        'monto_total' => 50000,
        'saldo_pendiente' => 0,
        'estado' => false,
        'anulada' => true,
    ]);

    $html = $this->actingAs($user)->get(route('compras.index'))->assertOk()->getContent();

    expect($html)
        ->toContain('class="col-acciones" style="--acciones:5;"')
        ->toContain($anulada->numero_formateado)
        ->not->toContain('modalAnularCompraAbrir('.$anulada->id.')')
        ->not->toContain('id="delete-form-'.$anulada->id.'"');

    // Abonar, Anular y Eliminar reservan su espacio.
    expect(substr_count($html, 'btn-slot-vacio" aria-hidden="true"'))->toBe(3);
});

it('detalle de cartera: historial responsive, anular solo ícono y observación con tooltip', function () {
    $user = User::factory()->admin()->create();
    $observacion = str_repeat('Observación larga del abono ', 10);
    $factura = vistasFactura($user, vistasCliente($user), saldo: 0, abono: 50000, observacion: $observacion);

    $this->actingAs($user)
        ->get(route('carteraClientes.show', $factura->carteraCliente->id))
        ->assertOk()
        ->assertSee('<div class="table-responsive">', false)
        ->assertSee('title="Anular abono" aria-label="Anular abono"', false)
        ->assertDontSee('<i class="fas fa-ban"></i> Anular', false)
        ->assertSee('title="'.e($observacion).'"', false)
        ->assertSee('class="saldo-cero"', false)
        ->assertSee('Factura '.$factura->numero_formateado);
});

it('los mensajes flash dicen Éxito', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->withSession(['successMsg' => 'Guardado'])
        ->get(route('facturas.index'))
        ->assertSee('Éxito -')
        ->assertDontSee('Suceso');
});
