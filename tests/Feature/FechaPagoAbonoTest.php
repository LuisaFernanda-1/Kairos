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

/*
 * Fecha del pago en los abonos: permite registrar hoy un pago recibido otro día,
 * pero nunca con fecha futura ni anterior a la factura o compra.
 */

function fechaPagoFactura(User $user, string $fecha = '-10 days'): Factura
{
    $cliente = Cliente::create([
        'nombre' => 'Cliente Test', 'telefono' => '3000000001', 'direccion' => 'Calle 2', 'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com', 'estado' => 1, 'registrado_por' => $user->id,
    ]);
    $factura = Factura::create([
        'numero' => 1, 'cliente_id' => $cliente->id, 'fecha' => now()->modify($fecha)->setTime(15, 30),
        'total' => 100000, 'estado' => 0, 'registrado_por' => $user->id,
    ]);
    CarteraCliente::create(['factura_id' => $factura->id, 'monto_total' => 100000, 'saldo_pendiente' => 100000, 'estado' => true]);

    return $factura;
}

function fechaPagoCompra(User $user): Compra
{
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Test', 'nit' => '123456-7', 'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com', 'direccion' => 'Calle 1', 'registrado_por' => $user->id,
    ]);
    $compra = Compra::create([
        'proveedor_id' => $proveedor->id, 'fecha_compra' => now()->subDays(5)->toDateString(),
        'total_compra' => 50000, 'estado' => 0, 'registrado_por' => $user->id,
    ]);
    CarteraProveedor::create(['compra_id' => $compra->id, 'monto_total' => 50000, 'saldo_pendiente' => 50000, 'estado' => true]);

    return $compra;
}

it('registra un abono con la fecha en que se recibió el pago', function () {
    $user = User::factory()->create();
    $cartera = fechaPagoFactura($user)->carteraCliente;
    $ayer = now()->subDay()->toDateString();

    $this->actingAs($user)
        ->post(route('carteraClientes.abono', $cartera->id), ['monto' => 1000, 'metodo_pago' => 'efectivo', 'fecha_pago' => $ayer])
        ->assertSessionHasNoErrors();

    $abono = Abono::firstOrFail();
    expect($abono->fecha_pago->toDateString())->toBe($ayer)
        ->and($abono->created_at->isToday())->toBeTrue();
});

it('sin fecha del pago usa la de hoy', function () {
    $user = User::factory()->create();
    $cartera = fechaPagoFactura($user)->carteraCliente;

    $this->actingAs($user)
        ->post(route('carteraClientes.abono', $cartera->id), ['monto' => 1000, 'metodo_pago' => 'efectivo'])
        ->assertSessionHasNoErrors();

    expect(Abono::firstOrFail()->fecha_pago->isToday())->toBeTrue();
});

it('rechaza una fecha del pago futura o anterior a la factura', function () {
    $user = User::factory()->create();
    $factura = fechaPagoFactura($user);
    $cartera = $factura->carteraCliente;
    $datos = ['monto' => 1000, 'metodo_pago' => 'efectivo'];

    $this->actingAs($user)
        ->post(route('carteraClientes.abono', $cartera->id), $datos + ['fecha_pago' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors(['fecha_pago' => 'La fecha del pago no puede ser futura.']);

    $this->post(route('carteraClientes.abono', $cartera->id), $datos + ['fecha_pago' => $factura->fecha->copy()->subDay()->toDateString()])
        ->assertSessionHasErrors('fecha_pago');

    // El mismo día de la factura sí vale, aunque la factura tenga hora (15:30).
    $this->post(route('carteraClientes.abono', $cartera->id), $datos + ['fecha_pago' => $factura->fecha->toDateString()])
        ->assertSessionHasNoErrors();

    expect(Abono::count())->toBe(1)
        ->and((float) $cartera->fresh()->saldo_pendiente)->toBe(99000.0);
});

it('el pago desde Facturación valida la fecha y responde en JSON', function () {
    $user = User::factory()->create();
    $factura = fechaPagoFactura($user, '-3 days');

    $this->actingAs($user)
        ->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo', 'monto' => 1000, 'fecha_pago' => now()->subDays(4)->toDateString()])
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'no puede ser anterior a la fecha de la factura'));

    $this->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo', 'monto' => 1000, 'fecha_pago' => now()->addDay()->toDateString()])
        ->assertStatus(422);

    $this->postJson(route('facturas.pagar', $factura->id), ['metodo_pago' => 'efectivo', 'monto' => 1000, 'fecha_pago' => now()->subDays(2)->toDateString()])
        ->assertOk();

    expect(Abono::count())->toBe(1)
        ->and(Abono::first()->fecha_pago->toDateString())->toBe(now()->subDays(2)->toDateString());
});

it('los pagos a proveedores también validan contra la fecha de la compra', function () {
    $admin = User::factory()->admin()->create();
    $compra = fechaPagoCompra($admin);
    $cartera = $compra->carteraProveedor;

    $this->actingAs($admin)
        ->post(route('carteraProveedores.abono', $cartera->id), ['monto' => 1000, 'metodo_pago' => 'efectivo', 'fecha_pago' => now()->subDays(6)->toDateString()])
        ->assertSessionHasErrors('fecha_pago');

    $this->postJson(route('compras.pagar', $compra->id), ['metodo_pago' => 'efectivo', 'monto' => 1000, 'fecha_pago' => now()->subDays(6)->toDateString()])
        ->assertStatus(422);

    $this->postJson(route('compras.pagar', $compra->id), ['metodo_pago' => 'efectivo', 'monto' => 1000, 'fecha_pago' => now()->subDays(5)->toDateString()])
        ->assertOk();

    expect(Abono::count())->toBe(1);
});

it('el historial muestra la fecha del pago y lo ordena por ella', function () {
    $user = User::factory()->create();
    $cartera = fechaPagoFactura($user)->carteraCliente;
    $this->actingAs($user);

    // Se registra primero el pago más reciente y después uno de hace una semana.
    $this->post(route('carteraClientes.abono', $cartera->id), ['monto' => 1000, 'metodo_pago' => 'efectivo', 'fecha_pago' => now()->subDay()->toDateString()]);
    $this->post(route('carteraClientes.abono', $cartera->id), ['monto' => 2000, 'metodo_pago' => 'efectivo', 'fecha_pago' => now()->subDays(7)->toDateString()]);

    expect($cartera->abonosHistorial()->pluck('monto')->map(fn ($m) => (float) $m)->all())->toBe([1000.0, 2000.0]);

    $this->get(route('carteraClientes.show', $cartera->id))
        ->assertOk()
        ->assertSee('Fecha pago')
        ->assertSee(now()->subDays(7)->format('d/m/Y'))
        ->assertSee('Registrado el '.now()->format('d/m/Y'));
});

it('los formularios de pago tienen el campo fecha con tope en hoy', function () {
    $user = User::factory()->create();
    $factura = fechaPagoFactura($user);
    $hoy = now()->toDateString();
    $this->actingAs($user);

    $this->get(route('facturas.index'))
        ->assertSee('name="fecha_pago"', false)
        ->assertSee('max="'.$hoy.'"', false)
        ->assertSee("'".$factura->fecha->toDateString()."')", false);

    $this->get(route('carteraClientes.index'))
        ->assertSee('id="modalAbonoCarteraFechaPago"', false)
        ->assertSee('max="'.$hoy.'"', false);
});
