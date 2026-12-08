<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Contraseña temporal aleatoria: se muestra una sola vez en la consola y el
        // sistema obliga a cambiarla en el primer ingreso. Nunca se guarda en el código.
        $temporal = Str::password(14, symbols: false);

        $admin = User::create([
            'name' => 'Kairos Admin',
            'email' => 'admin@kairos.com',
            'password' => $temporal,
        ]);

        $admin->rol = User::ROL_ADMIN;
        $admin->debe_cambiar_password = true;
        $admin->save();

        $this->command?->warn("Administrador: admin@kairos.com · contraseña temporal: {$temporal}");
        $this->command?->warn('Guárdela ahora: no se vuelve a mostrar. Kairos pedirá cambiarla al entrar.');
    }
}
