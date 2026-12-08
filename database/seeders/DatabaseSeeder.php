<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Kairos Admin',
            'email' => 'admin@kairos.com',
            'password' => bcrypt(\Illuminate\Support\Str::password(14)), // cambiarla desde Usuarios al primer ingreso
        ]);

        $admin->rol = User::ROL_ADMIN;
        $admin->save();
    }
}
