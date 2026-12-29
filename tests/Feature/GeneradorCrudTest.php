<?php

namespace Tests\Feature;

use App\Crud\GeneradorCrud;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** El generador escribe en una carpeta temporal: estas pruebas no tocan tu proyecto. */
class GeneradorCrudTest extends TestCase
{
    private const CAMPOS = 'nombre:string(120), correo:email:unique, categoria:belongsTo:nullable, activo:boolean';

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->base = sys_get_temp_dir().'/crud-'.uniqid();
        File::ensureDirectoryExists("{$this->base}/routes");
        File::ensureDirectoryExists("{$this->base}/resources/views/partials");
        File::put("{$this->base}/routes/web.php", "<?php\n\n// crud:rutas\n");
        File::put("{$this->base}/routes/api.php", "<?php\n\n// crud:rutas\n");
        File::put("{$this->base}/resources/views/partials/menu.blade.php", "{{-- crud:menu --}}\n");

        $this->app->bind(GeneradorCrud::class, fn () => new GeneradorCrud(new Filesystem, config('crud'), $this->base));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);

        parent::tearDown();
    }

    private function crear(array $opciones = [])
    {
        return $this->artisan('crear:crud', ['modelo' => 'Proveedor', '--campos' => self::CAMPOS, ...$opciones]);
    }

    private function leer(string $ruta): string
    {
        return File::get("{$this->base}/{$ruta}");
    }

    public function test_crea_todos_los_archivos(): void
    {
        $this->crear()->assertSuccessful()->run();

        foreach (['app/Models/Proveedor.php', 'app/Http/Requests/ProveedorRequest.php', 'app/Http/Controllers/ProveedorController.php', 'database/factories/ProveedorFactory.php', 'tests/Feature/ProveedorTest.php', 'resources/views/proveedores/index.blade.php'] as $ruta) {
            $this->assertFileExists("{$this->base}/{$ruta}");
        }

        $migracion = File::get(File::glob("{$this->base}/database/migrations/*_create_proveedores_table.php")[0]);
        $this->assertStringContainsString("\$table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();", $migracion);
        $this->assertStringContainsString("Rule::unique('proveedores', 'correo')->ignore(\$this->route('proveedor'))", $this->leer('app/Http/Requests/ProveedorRequest.php'));
        $this->assertStringContainsString("['proveedores' => 'proveedor']", $this->leer('routes/web.php'));
    }

    public function test_simular_no_escribe_nada(): void
    {
        $this->crear(['--simular' => true])->assertSuccessful()->run();

        $this->assertDirectoryDoesNotExist("{$this->base}/app");
        $this->assertStringNotContainsString('proveedores', $this->leer('routes/web.php'));
    }

    public function test_no_pisa_archivos_ni_repite_la_ruta(): void
    {
        $this->crear()->run();
        File::put("{$this->base}/app/Models/Proveedor.php", '<?php // mío');

        $this->crear()->assertSuccessful()->run();

        $this->assertSame('<?php // mío', $this->leer('app/Models/Proveedor.php'));
        $this->assertSame(1, substr_count($this->leer('routes/web.php'), 'ProveedorController'));
        $this->assertCount(1, File::glob("{$this->base}/database/migrations/*"));

        $this->crear(['--forzar' => true])->assertSuccessful()->run();

        $this->assertStringContainsString('class Proveedor extends Model', $this->leer('app/Models/Proveedor.php'));
        $this->assertCount(1, File::glob("{$this->base}/database/migrations/*"));
    }

    public function test_el_estilo_api_no_crea_vistas(): void
    {
        $this->crear(['--estilo' => 'api'])->assertSuccessful()->run();

        $this->assertFileExists("{$this->base}/app/Http/Resources/ProveedorResource.php");
        $this->assertDirectoryDoesNotExist("{$this->base}/resources/views/proveedores");
        $this->assertStringContainsString('Route::apiResource', $this->leer('routes/api.php'));
    }

    public function test_usa_tus_plantillas_y_archivos_extra(): void
    {
        $plantillas = "{$this->base}/plantillas";
        File::copyDirectory(config('crud.plantillas'), $plantillas);
        File::put("{$plantillas}/web/policy.stub", "<?php\n\nnamespace App\\Policies;\n\nclass [[ clase ]]Policy {}\n");
        config([
            'crud.plantillas' => $plantillas,
            'crud.estilos.web.archivos.policy' => 'app/Policies/[[ clase ]]Policy.php',
        ]);

        $this->crear()->assertSuccessful()->run();

        $this->assertStringContainsString('class ProveedorPolicy {}', $this->leer('app/Policies/ProveedorPolicy.php'));
    }

    public function test_una_plantilla_rota_no_escribe_nada(): void
    {
        $plantillas = "{$this->base}/plantillas";
        File::copyDirectory(config('crud.plantillas'), $plantillas);
        config(['crud.plantillas' => $plantillas]);

        foreach (["<?php\n\nclass [[ clase ]] {" => 'PHP no válido', "<?php\n\n// [[ clse ]]" => 'Marcador desconocido'] as $stub => $mensaje) {
            File::put("{$plantillas}/web/prueba.stub", $stub);

            $this->crear()->expectsOutputToContain($mensaje)->assertFailed()->run();
            $this->assertDirectoryDoesNotExist("{$this->base}/app");
        }
    }

    public function test_avisa_si_falta_el_modelo_relacionado(): void
    {
        $this->crear(['--campos' => 'nombre, marca:belongsTo'])->assertFailed()->run();

        $this->assertDirectoryDoesNotExist("{$this->base}/app");
    }

    public function test_una_relacion_con_el_propio_modelo_debe_ser_nullable(): void
    {
        $this->crear(['--campos' => 'nombre, matriz:belongsTo(Proveedor)'])->assertFailed()->run();
        $this->crear(['--campos' => 'nombre, matriz:belongsTo(Proveedor):nullable'])->assertSuccessful()->run();

        $this->assertStringContainsString("'matriz_id' => null", $this->leer('database/factories/ProveedorFactory.php'));
    }

    public function test_borrar_un_registro_en_uso_muestra_un_aviso(): void
    {
        $this->artisan('migrate:fresh')->run();
        $producto = \App\Models\Producto::factory()->create();

        $this->from(route('categorias.index'))
            ->delete(route('categorias.destroy', $producto->categoria))
            ->assertRedirect(route('categorias.index'))
            ->assertSessionHas('error');
    }
}
