<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Kairos Admin',
            'email' => 'admin@kairos.com',
            'password' => bcrypt('kairos2024'),
        ]);
    }
}