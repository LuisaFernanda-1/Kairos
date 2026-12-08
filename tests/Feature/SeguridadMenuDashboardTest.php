<?php

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Vendedor;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

// ---------- Cambio de contraseña obligatorio ----------

it('un usuario creado por un administrador debe cambiar la contraseña antes de usar el sistema', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('usuarios.store'), [
        'name' => 'Vendedora', 'email' => 'v@kairos.com', 'rol' => User::ROL_USUARIO,
        'password' => 'Temporal123', 'password_confirmation' => 'Temporal123',
    ])->assertSessionHasNoErrors();

    $nuevo = User::where('email', 'v@kairos.com')->sole();
    expect($nuevo->debe_cambiar_password)->toBeTrue();

    $this->actingAs($nuevo);
    $this->get(route('home'))->assertRedirect(route('perfil.password'));
    $this->get(route('facturas.index'))->assertRedirect(route('perfil.password'));
    $this->postJson(route('facturas.pagar', 1), [])->assertForbidden();
    $this->get(route('perfil.password'))->assertOk()->assertSee('cámbiela para continuar');
});

it('cambia la contraseña con la actual correcta y libera el acceso', function () {
    $user = User::factory()->create(['password' => 'Temporal123']);
    $user->debe_cambiar_password = true;
    $user->save();
    $this->actingAs($user);

    $this->put(route('perfil.password.actualizar'), ['password_actual' => 'otra', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
        ->assertSessionHasErrors(['password_actual' => 'La contraseña actual no es correcta.']);
    $this->flushSession();
    $this->put(route('perfil.password.actualizar'), ['password_actual' => 'Temporal123', 'password' => 'Temporal123', 'password_confirmation' => 'Temporal123'])
        ->assertSessionHasErrors('password');
    $this->flushSession();
    $this->put(route('perfil.password.actualizar'), ['password_actual' => 'Temporal123', 'password' => 'solamente', 'password_confirmation' => 'solamente'])
        ->assertSessionHasErrors('password');
    $this->flushSession();

    $this->put(route('perfil.password.actualizar'), ['password_actual' => 'Temporal123', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
        ->assertRedirect(route('home'))->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->debe_cambiar_password)->toBeFalse()
        ->and(Hash::check('Nueva2026x', $user->password))->toBeTrue();
    $this->get(route('home'))->assertOk();
});

it('si el administrador asigna contraseña a otro usuario, ese usuario debe cambiarla; la propia no', function () {
    $admin = User::factory()->admin()->create();
    $otro = User::factory()->create();
    $datos = fn (User $u) => ['name' => $u->name, 'email' => $u->email, 'rol' => $u->rol, 'password' => 'Asignada123', 'password_confirmation' => 'Asignada123'];

    $this->actingAs($admin)->put(route('usuarios.update', $otro), $datos($otro))->assertSessionHasNoErrors();
    $this->put(route('usuarios.update', $admin), $datos($admin))->assertSessionHasNoErrors();

    expect($otro->fresh()->debe_cambiar_password)->toBeTrue()
        ->and($admin->fresh()->debe_cambiar_password)->toBeFalse();
});

it('debe_cambiar_password no se puede asignar masivamente', function () {
    $user = new User(['name' => 'X', 'email' => 'x@x.com', 'password' => 'a', 'debe_cambiar_password' => true]);
    expect($user->debe_cambiar_password)->toBeFalse();
});

it('el seeder crea el administrador con una contraseña aleatoria que debe cambiar', function () {
    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'admin@kairos.com')->sole();
    expect($admin->esAdmin())->toBeTrue()
        ->and($admin->debe_cambiar_password)->toBeTrue()
        ->and($admin->password)->not->toBeEmpty();
});

// ---------- Menú lateral ----------

it('el menú se organiza por secciones y oculta Configuración a quien no es administrador', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();

    $html = $this->actingAs($admin)->get(route('home'))->assertOk()->getContent();
    foreach (['Ventas', 'Compras', 'Inventario', 'Cartera', 'Configuración'] as $seccion) {
        expect($html)->toContain('<span>'.$seccion.'</span>');
    }
    // Caja y Reportes todavía no tienen módulos: no se muestran.
    expect($html)->not->toContain('<span>Caja</span>')->not->toContain('<span>Reportes</span>')
        ->toContain(route('usuarios.index'));

    $html = $this->actingAs($usuario)->get(route('home'))->assertOk()->getContent();
    expect($html)->not->toContain('<span>Configuración</span>')
        ->not->toContain(route('auditoria.index'))
        ->toContain('<span class="kairos-user-role">Usuario</span>');
});

it('ya no existe la ruta /dashboard duplicada', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertNotFound();
});

// ---------- Dashboard (SQLite) ----------

it('el dashboard agrupa las ventas por mes también en SQLite', function () {
    $u = User::factory()->create();
    $c = Cliente::create(['nombre' => 'C', 'nit' => '1', 'estado' => 1, 'registrado_por' => $u->id]);
    Factura::create(['cliente_id' => $c->id, 'fecha' => now(), 'total' => 30000, 'estado' => 1, 'registrado_por' => $u->id]);
    Factura::create(['cliente_id' => $c->id, 'fecha' => now()->subMonthNoOverflow(), 'total' => 12000, 'estado' => 1, 'registrado_por' => $u->id]);

    $datos = $this->actingAs($u)->get(route('home'))->assertOk()->viewData('mesesData');

    expect($datos[5])->toBe(30000.0)->and($datos[4])->toBe(12000.0);
});

// ---------- Contacto opcional ----------

it('proveedores y vendedores se pueden guardar sin teléfono ni correo', function () {
    $u = User::factory()->create();

    expect(Proveedor::create(['nombre' => 'P', 'nit' => '2', 'registrado_por' => $u->id])->exists)->toBeTrue()
        ->and(Vendedor::create(['nombre' => 'V', 'estado' => 1, 'fecha_registro' => now(), 'registrado_por' => $u->id])->exists)->toBeTrue();
});

// ---------- Exportación de la base limpia ----------

it('kairos:exportar-sql-limpio exige MySQL y no toca la base actual', function () {
    $this->artisan('kairos:exportar-sql-limpio')
        ->expectsOutputToContain('necesita una conexión MySQL/MariaDB')
        ->assertFailed();
});
