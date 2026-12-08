<?php

use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Factura;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * estado de factura y compra: 1 = pagada, 0 = pendiente.
 * El saldo de referencia es el de su cartera (clientes / proveedores).
 */
function coherenciaCrearFactura(User $user, float $saldo, int $estado): Factura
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
        'estado' => $estado,
        'registrado_por' => $user->id,
    ]);

    CarteraCliente::create([
        'factura_id' => $factura->id,
        'monto_total' => 50000,
        'saldo_pendiente' => $saldo,
        'estado' => $saldo > 0,
    ]);

    return $factura;
}

function coherenciaCrearCompra(User $user, float $saldo, int $estado, bool $conCartera = true): Compra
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
        'estado' => $estado,
        'registrado_por' => $user->id,
    ]);

    if ($conCartera) {
        CarteraProveedor::create([
            'compra_id' => $compra->id,
            'monto_total' => 50000,
            'saldo_pendiente' => $saldo,
            'estado' => $saldo > 0,
        ]);
    }

    return $compra;
}

// ---------- Factura ----------

it('factura: no permite marcar como pagada con saldo pendiente', function () {
    $user = User::factory()->admin()->create();
    $factura = coherenciaCrearFactura($user, saldo: 20000, estado: 0);

    $this->actingAs($user)
        ->postJson(route('cambioestadofactura'), ['id' => $factura->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pagada'));

    expect((int) $factura->fresh()->estado)->toBe(0);
});

it('factura: no permite marcar como pendiente sin saldo', function () {
    $user = User::factory()->admin()->create();
    $factura = coherenciaCrearFactura($user, saldo: 0, estado: 1);

    $this->actingAs($user)
        ->postJson(route('cambioestadofactura'), ['id' => $factura->id, 'estado' => 0])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pendiente'));

    expect((int) $factura->fresh()->estado)->toBe(1);
});

it('factura: acepta el estado que corresponde al saldo', function () {
    $user = User::factory()->admin()->create();
    // Dato incoherente previo: saldo 0 pero marcada pendiente.
    $factura = coherenciaCrearFactura($user, saldo: 0, estado: 0);

    $this->actingAs($user)
        ->postJson(route('cambioestadofactura'), ['id' => $factura->id, 'estado' => 1])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect((int) $factura->fresh()->estado)->toBe(1);
});

it('factura: valida los datos del cambio de estado', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->postJson(route('cambioestadofactura'), ['id' => 999999, 'estado' => 'pagada'])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonValidationErrors(['id', 'estado']);
});

// ---------- Compra ----------

it('compra: no permite marcar como pagada con saldo pendiente', function () {
    $user = User::factory()->admin()->create();
    $compra = coherenciaCrearCompra($user, saldo: 20000, estado: 0);

    $this->actingAs($user)
        ->postJson(route('cambioestadocompra'), ['id' => $compra->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pagada'));

    expect((int) $compra->fresh()->estado)->toBe(0);
});

it('compra: no permite marcar como pendiente sin saldo', function () {
    $user = User::factory()->admin()->create();
    $compra = coherenciaCrearCompra($user, saldo: 0, estado: 1);

    $this->actingAs($user)
        ->postJson(route('cambioestadocompra'), ['id' => $compra->id, 'estado' => 0])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pendiente'));

    expect((int) $compra->fresh()->estado)->toBe(1);
});

it('compra: acepta el estado que corresponde al saldo', function () {
    $user = User::factory()->admin()->create();
    // Dato incoherente previo: marcada pagada pero con saldo pendiente.
    $compra = coherenciaCrearCompra($user, saldo: 20000, estado: 1);

    $this->actingAs($user)
        ->postJson(route('cambioestadocompra'), ['id' => $compra->id, 'estado' => 0])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect((int) $compra->fresh()->estado)->toBe(0);
});

it('compra: los errores de validación responden JSON 422', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->postJson(route('cambioestadocompra'), ['id' => 999999, 'estado' => 'pagada'])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonValidationErrors(['id', 'estado']);
});

it('compra: rechaza el cambio si está anulada o no tiene cartera', function () {
    $user = User::factory()->admin()->create();

    $anulada = coherenciaCrearCompra($user, saldo: 0, estado: 0);
    $anulada->update(['anulada' => true]);

    $this->actingAs($user)
        ->postJson(route('cambioestadocompra'), ['id' => $anulada->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'anulada'));

    $sinCartera = coherenciaCrearCompra($user, saldo: 0, estado: 0, conCartera: false);

    $this->postJson(route('cambioestadocompra'), ['id' => $sinCartera->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'no tiene cartera asociada'));

    expect((int) $anulada->fresh()->estado)->toBe(0)
        ->and((int) $sinCartera->fresh()->estado)->toBe(0);
});
