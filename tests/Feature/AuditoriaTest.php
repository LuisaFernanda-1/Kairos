<?php

use App\Models\Auditoria;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function auditoriaCrearCliente(User $user): Cliente
{
    return Cliente::create([
        'nombre' => 'Cliente Auditado',
        'telefono' => '3000000001',
        'direccion' => 'Calle 2',
        'nit' => '987654-3',
        'correo_electronico' => 'cliente@test.com',
        'registrado_por' => $user->id,
    ]);
}

it('registra la creación de un registro con el usuario autenticado', function () {
    $user = User::factory()->create(['name' => 'Ana']);
    $this->actingAs($user);

    $cliente = auditoriaCrearCliente($user);

    $registro = Auditoria::where('auditable_type', Cliente::class)
        ->where('auditable_id', $cliente->id)
        ->where('evento', 'creado')
        ->first();

    expect($registro)->not->toBeNull()
        ->and($registro->user_id)->toBe($user->id)
        ->and($registro->usuario_nombre)->toBe('Ana')
        ->and($registro->valores_nuevos['nombre'])->toBe('Cliente Auditado')
        ->and($registro->valores_nuevos)->not->toHaveKey('created_at');
});

it('registra solo los campos modificados con su valor anterior y nuevo', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cliente = auditoriaCrearCliente($user);

    $cliente->update(['telefono' => '3111111111']);

    $registro = Auditoria::where('evento', 'actualizado')->where('auditable_id', $cliente->id)->first();

    expect($registro->valores_anteriores)->toBe(['telefono' => '3000000001'])
        ->and($registro->valores_nuevos)->toBe(['telefono' => '3111111111']);
});

it('no registra actualizaciones sin cambios reales', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cliente = auditoriaCrearCliente($user);

    $cliente->save();

    expect(Auditoria::where('evento', 'actualizado')->count())->toBe(0);
});

it('registra la eliminación con los valores que tenía el registro', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $cliente = auditoriaCrearCliente($user);
    $id = $cliente->id;

    $cliente->delete();

    $registro = Auditoria::where('evento', 'eliminado')->where('auditable_id', $id)->first();

    expect($registro->valores_anteriores['nombre'])->toBe('Cliente Auditado')
        ->and($registro->urlRegistro())->toBeNull();
});

it('nunca guarda contraseñas ni tokens en la bitácora', function () {
    $user = User::factory()->create();

    $user->update(['password' => 'nueva-clave-segura']);

    $creado = Auditoria::where('evento', 'creado')->where('auditable_type', User::class)->first();
    $actualizado = Auditoria::where('evento', 'actualizado')->where('auditable_type', User::class)->first();

    expect($creado->valores_nuevos)->not->toHaveKey('password')
        ->and($creado->valores_nuevos)->not->toHaveKey('remember_token')
        ->and($actualizado->valores_nuevos['password'])->toBe('(modificada)')
        ->and(json_encode($actualizado->getAttributes()))->not->toContain('$2y$');
});

it('registra inicios de sesión exitosos y fallidos', function () {
    $user = User::factory()->create(['email' => 'ana@test.com', 'password' => 'secreto123']);

    $this->post('/login', ['email' => 'ana@test.com', 'password' => 'incorrecta']);
    $this->post('/login', ['email' => 'ana@test.com', 'password' => 'secreto123']);

    $fallido = Auditoria::where('evento', 'login_fallido')->first();
    $login = Auditoria::where('evento', 'login')->first();

    expect($fallido->user_id)->toBeNull()
        ->and($fallido->valores_nuevos)->toBe(['email' => 'ana@test.com', 'cuenta_existe' => true])
        ->and(json_encode($fallido->getAttributes()))->not->toContain('incorrecta')
        ->and($login->user_id)->toBe($user->id)
        ->and($login->ip_address)->not->toBeNull();
});

it('los registros de auditoría son inmutables', function () {
    $user = User::factory()->create();
    $registro = Auditoria::where('auditable_type', User::class)->first();

    expect(fn () => $registro->update(['evento' => 'otro']))->toThrow(LogicException::class)
        ->and(fn () => $registro->delete())->toThrow(LogicException::class);
});

it('muestra el listado y el detalle de auditoría con filtros', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $cliente = auditoriaCrearCliente($user);
    $cliente->update(['telefono' => '3222222222']);

    $this->get(route('auditoria.index', ['modulo' => Cliente::class, 'evento' => 'actualizado']))
        ->assertOk()
        ->assertSee('Actualizado')
        ->assertSee('<span class="campo-chip">Teléfono</span>', false);

    $registro = Auditoria::where('evento', 'actualizado')->first();

    $this->get(route('auditoria.show', $registro->id))
        ->assertOk()
        ->assertSee('3000000001')
        ->assertSee('3222222222');
});

it('la auditoría requiere autenticación', function () {
    $this->get(route('auditoria.index'))->assertRedirect('/login');
});

it('depura los registros más antiguos que el período de retención', function () {
    User::factory()->create();
    $antiguo = Auditoria::registrar('login');
    Auditoria::whereKey($antiguo->id)->update(['created_at' => now()->subDays(800)]);

    $this->artisan('auditoria:depurar', ['--dias' => 730, '--force' => true])->assertSuccessful();

    expect(Auditoria::find($antiguo->id))->toBeNull()
        ->and(Auditoria::count())->toBeGreaterThan(0);
});
