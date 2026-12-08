<?php

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('los usuarios nuevos tienen rol usuario por defecto', function () {
    $user = User::factory()->create();

    expect($user->rol)->toBe(User::ROL_USUARIO)
        ->and($user->fresh()->esAdmin())->toBeFalse();
});

it('un usuario sin rol de administrador no puede ver la auditoría', function () {
    $user = User::factory()->create();
    $registro = Auditoria::first();

    $this->actingAs($user)->get(route('auditoria.index'))->assertForbidden();
    $this->actingAs($user)->get(route('auditoria.show', $registro->id))->assertForbidden();
});

it('el menú de auditoría solo aparece para administradores', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('clientes.index'))
        ->assertOk()
        ->assertDontSee(route('auditoria.index'));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('clientes.index'))
        ->assertOk()
        ->assertSee(route('auditoria.index'));
});

it('el registro público está deshabilitado', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Intruso',
        'email' => 'intruso@test.com',
        'password' => 'clave-segura-123',
        'password_confirmation' => 'clave-segura-123',
    ])->assertNotFound();

    expect(User::where('email', 'intruso@test.com')->exists())->toBeFalse();

    // Las páginas públicas ya no enlazan al registro.
    $this->get('/')->assertOk()->assertDontSee('Crear Cuenta');
    $this->get('/login')->assertOk()->assertDontSee('/register');
});

it('el comando usuarios:rol asigna el rol y queda auditado', function () {
    User::factory()->admin()->create();
    $user = User::factory()->create(['email' => 'ana@test.com']);

    $this->artisan('usuarios:rol', ['email' => 'ana@test.com', 'rol' => 'admin'])->assertSuccessful();

    expect($user->fresh()->esAdmin())->toBeTrue();

    $registro = Auditoria::where('auditable_type', User::class)
        ->where('auditable_id', $user->id)
        ->where('evento', 'actualizado')
        ->first();

    expect($registro->valores_anteriores)->toBe(['rol' => 'usuario'])
        ->and($registro->valores_nuevos)->toBe(['rol' => 'admin']);
});

it('el comando usuarios:rol rechaza roles inválidos y correos inexistentes', function () {
    User::factory()->create(['email' => 'ana@test.com']);

    $this->artisan('usuarios:rol', ['email' => 'ana@test.com', 'rol' => 'superusuario'])->assertFailed();
    $this->artisan('usuarios:rol', ['email' => 'nadie@test.com', 'rol' => 'admin'])->assertFailed();
});

it('no se puede quitar el rol al último administrador', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin@test.com']);

    $this->artisan('usuarios:rol', ['email' => 'admin@test.com', 'rol' => 'usuario'])->assertFailed();

    expect($admin->fresh()->esAdmin())->toBeTrue();

    User::factory()->admin()->create();

    $this->artisan('usuarios:rol', ['email' => 'admin@test.com', 'rol' => 'usuario'])->assertSuccessful();

    expect($admin->fresh()->esAdmin())->toBeFalse();
});
