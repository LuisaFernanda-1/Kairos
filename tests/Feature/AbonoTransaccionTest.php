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
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

/*
 * Simula un fallo después de guardar el abono: al intentar guardar la cartera
 * (dentro de recalcular()) se lanza una excepción. Nada debe quedar guardado.
 */

function transaccionCrearCarteraCliente(User $user, float $saldo = 50000): CarteraCliente
{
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
        'total' => 50000,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);

    return CarteraCliente::create([
        'factura_id' => $factura->id,
        'monto_total' => 50000,
        'saldo_pendiente' => $saldo,
        'estado' => $saldo > 0,
    ]);
}

function transaccionCrearCarteraProveedor(User $user, float $saldo = 50000): CarteraProveedor
{
    $proveedor = Proveedor::create([
        'nombre' => 'Proveedor Test',
        'nit' => '123456-7',
        'telefono' => '3000000000',
        'correo_electronico' => 'proveedor@test.com',
        'direccion' => 'Calle 1',
        'registrado_por' => $user->id,
    ]);

    $compra = Compra::create([
        'proveedor_id' => $proveedor->id,
        'fecha_compra' => now(),
        'total_compra' => 50000,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);

    return CarteraProveedor::create([
        'compra_id' => $compra->id,
        'monto_total' => 50000,
        'saldo_pendiente' => $saldo,
        'estado' => $saldo > 0,
    ]);
}

function transaccionFallarAlGuardar(string $modelo): void
{
    $modelo::saving(function () {
        // Deja constancia de que el abono ya se había escrito cuando ocurrió el fallo.
        $GLOBALS['abonosAlFallar'] = Abono::count();

        throw new RuntimeException('Fallo simulado al guardar la cartera');
    });
}

it('cartera de clientes: si falla al registrar un abono muestra un mensaje amigable, no queda ni el abono ni el cambio de saldo', function () {
    $user = User::factory()->admin()->create();
    $cartera = transaccionCrearCarteraCliente($user);
    transaccionFallarAlGuardar(CarteraCliente::class);

    Log::spy();

    $this->actingAs($user)
        ->from(route('carteraClientes.show', $cartera->id))
        ->post(route('carteraClientes.abono', $cartera->id), ['monto' => 20000, 'metodo_pago' => 'efectivo'])
        ->assertRedirect(route('carteraClientes.show', $cartera->id))
        ->assertSessionHasErrors();

    expect(session('errors')->first())->toBe('No se pudo registrar el abono. Intente de nuevo o contacte al administrador.');

    // El error queda en el log con el contexto del abono.
    Log::shouldHaveReceived('error')->withArgs(fn ($mensaje, $ctx) => str_contains($mensaje, 'Fallo simulado')
        && $ctx['cartera_id'] == $cartera->id && $ctx['monto'] == 20000)->once();

    $cartera = CarteraCliente::find($cartera->id);
    expect($GLOBALS['abonosAlFallar'])->toBe(1)
        ->and(Abono::count())->toBe(0)
        ->and((float) $cartera->saldo_pendiente)->toBe(50000.0)
        ->and((bool) $cartera->estado)->toBeTrue();
});

it('cartera de proveedores: si falla al registrar un abono muestra un mensaje amigable, no queda ni el abono ni el cambio de saldo', function () {
    $user = User::factory()->admin()->create();
    $cartera = transaccionCrearCarteraProveedor($user);
    transaccionFallarAlGuardar(CarteraProveedor::class);

    $this->actingAs($user)
        ->from(route('carteraProveedores.show', $cartera->id))
        ->post(route('carteraProveedores.abono', $cartera->id), ['monto' => 20000, 'metodo_pago' => 'efectivo'])
        ->assertRedirect(route('carteraProveedores.show', $cartera->id))
        ->assertSessionHasErrors();

    expect(session('errors')->first())->toBe('No se pudo registrar el abono. Intente de nuevo o contacte al administrador.');

    $cartera = CarteraProveedor::find($cartera->id);
    expect($GLOBALS['abonosAlFallar'])->toBe(1)
        ->and(Abono::count())->toBe(0)
        ->and((float) $cartera->saldo_pendiente)->toBe(50000.0)
        ->and((bool) $cartera->estado)->toBeTrue();
});

it('cartera de clientes: si falla al anular un abono muestra un mensaje amigable, el abono sigue activo y el saldo no cambia', function () {
    $user = User::factory()->admin()->create();
    $cartera = transaccionCrearCarteraCliente($user, saldo: 30000);
    $abono = Abono::create([
        'carterable_type' => CarteraCliente::class,
        'carterable_id' => $cartera->id,
        'monto' => 20000,
        'metodo_pago' => 'efectivo',
        'registrado_por' => $user->id,
    ]);
    transaccionFallarAlGuardar(CarteraCliente::class);

    $this->actingAs($user)
        ->from(route('carteraClientes.show', $cartera->id))
        ->delete(route('carteraClientes.abono.anular', [$cartera->id, $abono->id]))
        ->assertRedirect(route('carteraClientes.show', $cartera->id))
        ->assertSessionHasErrors();

    expect(session('errors')->first())->toBe('No se pudo anular el abono. Intente de nuevo o contacte al administrador.');

    expect((bool) $abono->fresh()->anulado)->toBeFalse()
        ->and((float) CarteraCliente::find($cartera->id)->saldo_pendiente)->toBe(30000.0);
});

it('cartera de proveedores: si falla al anular un abono muestra un mensaje amigable, el abono sigue activo y el saldo no cambia', function () {
    $user = User::factory()->admin()->create();
    $cartera = transaccionCrearCarteraProveedor($user, saldo: 30000);
    $abono = Abono::create([
        'carterable_type' => CarteraProveedor::class,
        'carterable_id' => $cartera->id,
        'monto' => 20000,
        'metodo_pago' => 'efectivo',
        'registrado_por' => $user->id,
    ]);
    transaccionFallarAlGuardar(CarteraProveedor::class);

    $this->actingAs($user)
        ->from(route('carteraProveedores.show', $cartera->id))
        ->delete(route('carteraProveedores.abono.anular', [$cartera->id, $abono->id]))
        ->assertRedirect(route('carteraProveedores.show', $cartera->id))
        ->assertSessionHasErrors();

    expect(session('errors')->first())->toBe('No se pudo anular el abono. Intente de nuevo o contacte al administrador.');

    expect((bool) $abono->fresh()->anulado)->toBeFalse()
        ->and((float) CarteraProveedor::find($cartera->id)->saldo_pendiente)->toBe(30000.0);
});

it('el monto mayor al saldo sigue devolviendo el error de validación en el formulario', function () {
    $user = User::factory()->admin()->create();
    $cartera = transaccionCrearCarteraProveedor($user, saldo: 10000);

    $this->actingAs($user)
        ->from(route('carteraProveedores.index'))
        ->post(route('carteraProveedores.abono', $cartera->id), ['monto' => 20000, 'metodo_pago' => 'efectivo'])
        ->assertRedirect(route('carteraProveedores.index'))
        ->assertSessionHasErrors('monto');

    expect(Abono::count())->toBe(0);
});
