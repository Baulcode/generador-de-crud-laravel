<?php

namespace App\Console\Commands;

use App\Crud\AnalizadorCampos;
use App\Crud\CrudException;
use App\Crud\GeneradorCrud;
use App\Crud\Nombres;
use Illuminate\Console\Command;

use function Laravel\Prompts\text;

class CrearCrud extends Command
{
    protected $signature = 'crear:crud
        {modelo : Nombre del modelo en singular: Producto}
        {--campos= : Lista de campos: "nombre:string(120), precio:decimal(10,2):min(0), categoria:belongsTo"}
        {--estilo= : Juego de plantillas de config/crud.php (web, api…)}
        {--tabla= : Tabla, si el plural automático no es correcto}
        {--singular= : Texto visible en singular, con acentos: "Categoría"}
        {--plural= : Texto visible en plural: "Categorías"}
        {--simular : Muestra lo que haría sin escribir nada}
        {--forzar : Reemplaza los archivos que ya existan}
        {--migrar : Ejecuta las migraciones al terminar}';

    protected $description = 'Crea modelo, migración, factory, Form Request, controlador, vistas y pruebas con tus plantillas';

    public function handle(GeneradorCrud $generador): int
    {
        $definicion = (string) $this->option('campos');
        if ($definicion === '' && $this->input->isInteractive()) {
            $definicion = text(
                label: '¿Qué campos tiene?',
                placeholder: 'nombre:string(120), precio:decimal(10,2):min(0), activo:boolean',
                required: true,
            );
        }

        try {
            $nombres = new Nombres(
                (string) $this->argument('modelo'),
                $this->option('tabla'),
                $this->option('singular'),
                $this->option('plural'),
            );
            $archivos = $generador->preparar(
                $nombres,
                AnalizadorCampos::analizar($definicion),
                $this->option('estilo') ?: config('crud.estilo'),
                (bool) $this->option('forzar'),
            );
        } catch (CrudException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $simular = (bool) $this->option('simular');
        if (! $simular) {
            $generador->escribir($archivos);
        }

        $this->components->info($simular ? "Simulación de {$nombres->clase}: no se ha escrito nada" : "CRUD de {$nombres->clase}");
        foreach ($archivos as $archivo) {
            $this->components->twoColumnDetail($archivo['ruta'], match ($archivo['estado']) {
                'nuevo' => '<fg=green>NUEVO</>',
                'modificado' => '<fg=blue>MODIFICADO</>',
                'reemplazado' => '<fg=yellow>REEMPLAZADO</>',
                'existe' => '<fg=gray>YA EXISTE, SIN CAMBIOS</>',
            });
        }
        $this->newLine();

        if ($simular) {
            return self::SUCCESS;
        }
        if ($this->option('migrar')) {
            return $this->call('migrate');
        }

        $this->components->bulletList([
            'Crea la tabla: php artisan migrate',
            "Ejecuta las pruebas: php artisan test --filter={$nombres->clase}Test",
        ]);

        return self::SUCCESS;
    }
}
