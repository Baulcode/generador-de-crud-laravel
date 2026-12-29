<?php

namespace Tests\Feature\Api;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    private const COMPARABLES = ['nombre', 'sku', 'categoria_id', 'stock', 'estado'];

    public function test_lista_y_muestra_registros(): void
    {
        $registro = Producto::factory()->create();

        $this->getJson(route('api.productos.index'))->assertOk()->assertJsonPath('data.0.id', $registro->id);
        $this->getJson(route('api.productos.show', $registro))->assertOk()->assertJsonPath('data.id', $registro->id);
    }

    public function test_crea_un_registro(): void
    {
        $datos = Producto::factory()->raw();

        $this->postJson(route('api.productos.store'), $datos)->assertCreated();

        $this->assertDatabaseHas('productos', Arr::only($datos, self::COMPARABLES));
    }

    public function test_valida_los_campos_obligatorios(): void
    {
        $this->postJson(route('api.productos.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'sku', 'categoria_id', 'precio', 'stock', 'estado']);
    }

    public function test_actualiza_y_elimina_un_registro(): void
    {
        $registro = Producto::factory()->create();
        $datos = Producto::factory()->raw();

        $this->putJson(route('api.productos.update', $registro), $datos)->assertOk();
        $this->assertDatabaseHas('productos', ['id' => $registro->id, ...Arr::only($datos, self::COMPARABLES)]);

        $this->deleteJson(route('api.productos.destroy', $registro))->assertNoContent();
        $this->assertModelMissing($registro);
    }
}
