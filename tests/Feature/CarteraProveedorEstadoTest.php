<?php

use App\Models\Abono;
use App\Models\CarteraProveedor;
use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Cartera de proveedor a crédito. estado: true = pendiente, false = pagada.
 */
function carteraEstadoCrear(User $user, float $saldo = 100000, bool $estado = true): CarteraProveedor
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
        'total_compra' => 100000,
        'estado' => 0,
        'registrado_por' => $user->id,
    ]);

    return CarteraProveedor::create([
        'compra_id' => $compra->id,
        'monto_total' => 100000,
        'saldo_pendiente' => $saldo,
        'estado' => $estado,
    ]);
}

function carteraEstadoAbonar($test, CarteraProveedor $cartera, float $monto)
{
    return $test->post(route('carteraProveedores.abono', $cartera->id), [
        'monto' => $monto,
        'metodo_pago' => 'efectivo',
    ]);
}

it('no permite marcar como pagada una cartera con saldo pendiente', function () {
    $user = User::factory()->admin()->create();
    $cartera = carteraEstadoCrear($user, saldo: 40000);

    $this->actingAs($user)
        ->postJson(route('cambioestadocarteraproveedor'), ['id' => $cartera->id, 'estado' => 0])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pagada'));

    expect((bool) $cartera->fresh()->estado)->toBeTrue();
});

it('no permite marcar como pendiente una cartera sin saldo', function () {
    $user = User::factory()->admin()->create();
    $cartera = carteraEstadoCrear($user, saldo: 0, estado: false);

    $this->actingAs($user)
        ->postJson(route('cambioestadocarteraproveedor'), ['id' => $cartera->id, 'estado' => 1])
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonPath('message', fn ($m) => str_contains($m, 'No se puede marcar como pendiente'));

    expect((bool) $cartera->fresh()->estado)->toBeFalse();
});

it('acepta el estado que corresponde al saldo y corrige un estado incoherente', function () {
    $user = User::factory()->admin()->create();
    // Dato incoherente previo: saldo 0 pero marcada pendiente.
    $cartera = carteraEstadoCrear($user, saldo: 0, estado: true);

    $this->actingAs($user)
        ->postJson(route('cambioestadocarteraproveedor'), ['id' => $cartera->id, 'estado' => 0])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect((bool) $cartera->fresh()->estado)->toBeFalse();
});

it('valida los datos del cambio de estado', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->postJson(route('cambioestadocarteraproveedor'), ['id' => 999999, 'estado' => 'pagada'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['id', 'estado']);
});

it('registrar abonos hasta saldo 0 deja la cartera pagada', function () {
    $user = User::factory()->admin()->create();
    $cartera = carteraEstadoCrear($user, saldo: 100000);
    $this->actingAs($user);

    carteraEstadoAbonar($this, $cartera, 60000)->assertSessionHasNoErrors();

    $cartera->refresh();
    expect((float) $cartera->saldo_pendiente)->toBe(40000.0)
        ->and((bool) $cartera->estado)->toBeTrue();

    carteraEstadoAbonar($this, $cartera, 40000)->assertSessionHasNoErrors();

    $cartera->refresh();
    expect((float) $cartera->saldo_pendiente)->toBe(0.0)
        ->and((bool) $cartera->estado)->toBeFalse()
        ->and($cartera->estadoTexto())->toBe('Pagado')
        ->and((int) $cartera->compra->estado)->toBe(1);
});

it('anular un abono vuelve la cartera a pendiente', function () {
    $user = User::factory()->admin()->create();
    $cartera = carteraEstadoCrear($user, saldo: 100000);
    $this->actingAs($user);

    carteraEstadoAbonar($this, $cartera, 100000);
    expect((bool) $cartera->fresh()->estado)->toBeFalse();

    $abono = Abono::where('carterable_id', $cartera->id)->firstOrFail();

    $this->delete(route('carteraProveedores.abono.anular', [$cartera->id, $abono->id]))
        ->assertRedirect(route('carteraProveedores.show', $cartera->id));

    $cartera->refresh();
    expect((float) $cartera->saldo_pendiente)->toBe(100000.0)
        ->and((bool) $cartera->estado)->toBeTrue()
        ->and($cartera->estadoTexto())->toBe('Pendiente')
        ->and((int) $cartera->compra->estado)->toBe(0);
});

it('los interruptores de estado usan URLs generadas por Laravel', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('usuarios.index'))
        ->assertOk()
        ->assertSee('data-url="'.route('cambioestadousuario').'"', false)
        ->assertSee('statuschange.js?v=', false);
});
