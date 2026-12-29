<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Producto> */
class ProductoFactory extends Factory
{
    protected $model = Producto::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->words(3, true),
            'sku' => fake()->unique()->bothify('?##?##?#'),
            'categoria_id' => Categoria::factory(),
            'precio' => fake()->randomFloat(2, 0, 1000),
            'stock' => fake()->numberBetween(0, 1000),
            'estado' => fake()->randomElement(Producto::ESTADO_OPCIONES),
            'disponible_desde' => fake()->date(),
            'descripcion' => fake()->paragraph(),
        ];
    }
}
