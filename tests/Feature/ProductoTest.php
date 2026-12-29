<?php

namespace Tests\Feature;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    /** Campos que se guardan tal cual y se pueden comparar en la base de datos. */
    private const COMPARABLES = ['nombre', 'sku', 'categoria_id', 'stock', 'estado'];

    public function test_muestra_el_listado_y_los_formularios(): void
    {
        $registro = Producto::factory()->create();

        $this->get(route('productos.index'))->assertOk()->assertSee(route('productos.edit', $registro));
        $this->get(route('productos.index', ['buscar' => 'texto-que-no-existe']))->assertOk();
        $this->get(route('productos.create'))->assertOk();
        $this->get(route('productos.edit', $registro))->assertOk();
    }

    public function test_crea_un_registro(): void
    {
        $datos = Producto::factory()->raw();

        $this->post(route('productos.store'), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('productos.index'));

        $this->assertDatabaseCount('productos', 1);
        $this->assertDatabaseHas('productos', Arr::only($datos, self::COMPARABLES));
    }

    public function test_valida_los_campos_obligatorios(): void
    {
        $this->post(route('productos.store'), [])->assertSessionHasErrors(['nombre', 'sku', 'categoria_id', 'precio', 'stock', 'estado']);

        $this->assertDatabaseCount('productos', 0);
    }

    public function test_actualiza_un_registro(): void
    {
        $registro = Producto::factory()->create();
        $datos = Producto::factory()->raw();

        $this->put(route('productos.update', $registro), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('productos.index'));

        $this->assertDatabaseHas('productos', ['id' => $registro->id, ...Arr::only($datos, self::COMPARABLES)]);
    }

    public function test_guardar_sin_cambios_no_da_error_de_duplicado(): void
    {
        $datos = Producto::factory()->raw();
        $registro = Producto::create($datos);

        $this->put(route('productos.update', $registro), $datos)->assertSessionHasNoErrors();
    }

    public function test_elimina_un_registro(): void
    {
        $registro = Producto::factory()->create();

        $this->delete(route('productos.destroy', $registro))->assertRedirect(route('productos.index'));

        $this->assertModelMissing($registro);
    }
}
