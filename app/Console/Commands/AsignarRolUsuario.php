<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AsignarRolUsuario extends Command
{
    protected $signature = 'usuarios:rol
                            {email? : Correo del usuario (sin argumentos lista los usuarios y sus roles)}
                            {rol? : admin o usuario}';

    protected $description = 'Lista los usuarios con su rol o asigna el rol de un usuario';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (! $email) {
            $this->table(
                ['ID', 'Nombre', 'Correo', 'Rol', 'Estado'],
                User::orderBy('id')->get()->map(fn (User $u) => [
                    $u->id, $u->name, $u->email, User::ROLES[$u->rol] ?? $u->rol, $u->activo ? 'Activo' : 'Inactivo',
                ])
            );

            return self::SUCCESS;
        }

        $rol = $this->argument('rol');

        if (! array_key_exists((string) $rol, User::ROLES)) {
            $this->error('Rol inválido. Valores permitidos: '.implode(', ', array_keys(User::ROLES)).'.');

            return self::FAILURE;
        }

        $usuario = User::where('email', $email)->first();

        if (! $usuario) {
            $this->error("No existe un usuario con el correo {$email}.");

            return self::FAILURE;
        }

        if ($usuario->rol === $rol) {
            $this->info("{$usuario->name} ya tiene el rol ".User::ROLES[$rol].'.');

            return self::SUCCESS;
        }

        if ($usuario->esUltimoAdminActivo()) {
            $this->error('No se puede quitar el rol al último administrador. Asigne primero otro administrador.');

            return self::FAILURE;
        }

        // Asignación explícita: `rol` no es asignable masivamente. Queda registrada en auditoría.
        $usuario->rol = $rol;
        $usuario->save();

        $this->info("{$usuario->name} ({$usuario->email}) ahora tiene el rol ".User::ROLES[$rol].'.');

        return self::SUCCESS;
    }
}
