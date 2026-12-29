<?php

namespace Tests\Feature;

use App\Models\Categoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    /** Campos que se guardan tal cual y se pueden comparar en la base de datos. */
    private const COMPARABLES = ['nombre'];

    public function test_muestra_el_listado_y_los_formularios(): void
    {
        $registro = Categoria::factory()->create();

        $this->get(route('categorias.index'))->assertOk()->assertSee(route('categorias.edit', $registro));
        $this->get(route('categorias.index', ['buscar' => 'texto-que-no-existe']))->assertOk();
        $this->get(route('categorias.create'))->assertOk();
        $this->get(route('categorias.edit', $registro))->assertOk();
    }

    public function test_crea_un_registro(): void
    {
        $datos = Categoria::factory()->raw();

        $this->post(route('categorias.store'), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('categorias.index'));

        $this->assertDatabaseCount('categorias', 1);
        $this->assertDatabaseHas('categorias', Arr::only($datos, self::COMPARABLES));
    }

    public function test_valida_los_campos_obligatorios(): void
    {
        $this->post(route('categorias.store'), [])->assertSessionHasErrors(['nombre']);

        $this->assertDatabaseCount('categorias', 0);
    }

    public function test_actualiza_un_registro(): void
    {
        $registro = Categoria::factory()->create();
        $datos = Categoria::factory()->raw();

        $this->put(route('categorias.update', $registro), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('categorias.index'));

        $this->assertDatabaseHas('categorias', ['id' => $registro->id, ...Arr::only($datos, self::COMPARABLES)]);
    }

    public function test_guardar_sin_cambios_no_da_error_de_duplicado(): void
    {
        $datos = Categoria::factory()->raw();
        $registro = Categoria::create($datos);

        $this->put(route('categorias.update', $registro), $datos)->assertSessionHasNoErrors();
    }

    public function test_elimina_un_registro(): void
    {
        $registro = Categoria::factory()->create();

        $this->delete(route('categorias.destroy', $registro))->assertRedirect(route('categorias.index'));

        $this->assertModelMissing($registro);
    }
}
