<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function usuarioDatos(array $extra = []): array
{
    return array_merge([
        'name' => 'Ana Gómez',
        'email' => 'ana@kairos.com',
        'rol' => 'usuario',
        'password' => 'clave-segura-123',
        'password_confirmation' => 'clave-segura-123',
    ], $extra);
}

it('solo los administradores acceden a la gestión de usuarios', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->get(route('usuarios.index'))->assertForbidden();
    $this->actingAs($usuario)->get(route('usuarios.create'))->assertForbidden();
    $this->actingAs($usuario)->post(route('usuarios.store'), usuarioDatos())->assertForbidden();
    $this->actingAs($usuario)->postJson(route('cambioestadousuario'), ['id' => $usuario->id, 'estado' => 1])->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('usuarios.index'))
        ->assertOk()
        ->assertSee($usuario->email);
});

it('un administrador crea usuarios con rol y contraseña cifrada', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('usuarios.store'), usuarioDatos(['rol' => 'admin']))
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('successMsg');

    $nuevo = User::where('email', 'ana@kairos.com')->first();

    expect($nuevo->esAdmin())->toBeTrue()
        ->and($nuevo->activo)->toBeTrue()
        ->and(Hash::check('clave-segura-123', $nuevo->password))->toBeTrue();
});

it('valida los datos al crear un usuario', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin@kairos.com']);

    $this->actingAs($admin)
        ->post(route('usuarios.store'), usuarioDatos([
            'email' => 'admin@kairos.com',
            'rol' => 'superusuario',
            'password_confirmation' => 'otra-clave',
        ]))
        ->assertSessionHasErrors(['email', 'rol', 'password']);

    expect(User::count())->toBe(1);
});

it('al editar sin contraseña se conserva la actual', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create(['password' => 'clave-original']);

    $this->actingAs($admin)
        ->put(route('usuarios.update', $usuario), [
            'name' => 'Nombre Nuevo',
            'email' => $usuario->email,
            'rol' => 'usuario',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('usuarios.index'));

    $usuario->refresh();

    expect($usuario->name)->toBe('Nombre Nuevo')
        ->and(Hash::check('clave-original', $usuario->password))->toBeTrue();
});

it('un administrador no puede quitarse su propio rol', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('usuarios.update', $admin), usuarioDatos(['email' => $admin->email, 'rol' => 'usuario']))
        ->assertSessionHasErrors('rol');

    expect($admin->fresh()->esAdmin())->toBeTrue();
});

it('detecta al único administrador activo ignorando administradores inactivos', function () {
    $admin = User::factory()->admin()->create();
    $adminInactivo = User::factory()->admin()->create();
    $adminInactivo->activo = false;
    $adminInactivo->save();

    expect($admin->esUltimoAdminActivo())->toBeTrue()
        ->and($adminInactivo->esUltimoAdminActivo())->toBeFalse();

    User::factory()->admin()->create();

    expect($admin->esUltimoAdminActivo())->toBeFalse();
});

it('un administrador activa y desactiva usuarios', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();

    $this->actingAs($admin)
        ->postJson(route('cambioestadousuario'), ['id' => $usuario->id, 'estado' => 0])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($usuario->fresh()->activo)->toBeFalse();

    $this->actingAs($admin)
        ->postJson(route('cambioestadousuario'), ['id' => $usuario->id, 'estado' => 1])
        ->assertJson(['success' => true]);

    expect($usuario->fresh()->activo)->toBeTrue();
});

it('un administrador no puede desactivarse a sí mismo', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)
        ->postJson(route('cambioestadousuario'), ['id' => $admin->id, 'estado' => 0])
        ->assertJson(['success' => false]);

    expect($admin->fresh()->activo)->toBeTrue();
});

it('un usuario desactivado no puede iniciar sesión', function () {
    $usuario = User::factory()->create(['email' => 'ana@kairos.com', 'password' => 'clave-segura-123']);
    $usuario->activo = false;
    $usuario->save();

    $this->post('/login', ['email' => 'ana@kairos.com', 'password' => 'clave-segura-123'])
        ->assertSessionHasErrors(['email' => 'Tu cuenta está desactivada. Contacta a un administrador.']);

    $this->assertGuest();
});

it('una contraseña incorrecta no revela si la cuenta está desactivada', function () {
    $usuario = User::factory()->create(['email' => 'ana@kairos.com', 'password' => 'clave-segura-123']);
    $usuario->activo = false;
    $usuario->save();

    $this->post('/login', ['email' => 'ana@kairos.com', 'password' => 'incorrecta'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);
});

it('un usuario desactivado con sesión abierta es expulsado en la siguiente petición', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);

    $usuario->activo = false;
    $usuario->save();

    $this->get(route('clientes.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rol y activo no se pueden asignar masivamente', function () {
    $usuario = User::create([
        'name' => 'Intruso',
        'email' => 'intruso@test.com',
        'password' => 'clave-segura-123',
        'rol' => 'admin',
        'activo' => false,
    ]);

    expect($usuario->fresh()->esAdmin())->toBeFalse()
        ->and($usuario->fresh()->activo)->toBeTrue();
});

it('los formularios de crear y editar se muestran correctamente', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();

    $this->actingAs($admin)->get(route('usuarios.create'))
        ->assertOk()
        ->assertSee('Crear Usuario');

    $this->actingAs($admin)->get(route('usuarios.edit', $usuario))
        ->assertOk()
        ->assertSee($usuario->email)
        ->assertSee('conservar la contraseña actual');

    // Al editarse a sí mismo el rol aparece bloqueado.
    $this->actingAs($admin)->get(route('usuarios.edit', $admin))
        ->assertOk()
        ->assertSee('No puede cambiar su propio rol.');
});
