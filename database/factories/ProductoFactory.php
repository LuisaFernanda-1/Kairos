<?php

namespace Database\Factories;

use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductoFactory extends Factory
{
    public function definition()
    {
        return [
            'proveedor_id' => Proveedor::inRandomOrder()->first()->id,
            'nombre' => $this->faker->word(),

            'precio_compra' => $this->faker->randomFloat(2, 1, 100),
            'precio_venta1' => $this->faker->randomFloat(2, 1.5, 150),
            'precio_venta2' => $this->faker->randomFloat(2, 1.5, 150),
            'precio_venta3' => $this->faker->randomFloat(2, 1.5, 150),

            'stockActual' => $this->faker->numberBetween(0, 500),
            'stockMinimo' => 10,
            'estado' => 1,
            'registrado_por' => User::inRandomOrder()->first()->id,
        ];
    }
}
