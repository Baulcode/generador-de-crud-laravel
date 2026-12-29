<?php

namespace App\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use ParseError;
use PhpToken;

/**
 * Prepara en memoria todos los archivos del CRUD, comprueba que el PHP es válido y solo
 * entonces escribe: un error en una plantilla nunca deja el proyecto a medias.
 */
class GeneradorCrud
{
    /**
     * @param  array<string, mixed>  $config  contenido de config/crud.php
     * @param  string  $base  raíz donde se escribe (las pruebas usan una carpeta temporal)
     */
    public function __construct(
        private readonly Filesystem $disco,
        private readonly array $config,
        private readonly string $base,
    ) {}

    /**
     * @param  list<Campo>  $campos
     * @return list<array{ruta: string, contenido: string, estado: string}> estado: nuevo | existe | reemplazado | modificado
     */
    public function preparar(Nombres $nombres, array $campos, string $estilo, bool $forzar = false): array
    {
        $definicion = $this->config['estilos'][$estilo]
            ?? throw new CrudException("El estilo «{$estilo}» no existe. Disponibles: ".implode(', ', array_keys($this->config['estilos'])).'.');

        $marcas = $this->marcas($nombres, $campos, $estilo);
        $archivos = [];

        foreach ($definicion['archivos'] as $plantilla => $destino) {
            $ruta = Plantilla::rellenar($destino, $marcas, 'config/crud.php');
            $existente = $plantilla === 'migracion'
                ? $this->migracionExistente($nombres)
                : ($this->disco->exists("{$this->base}/{$ruta}") ? $ruta : null);

            $contenido = $this->rellenar($plantilla, $marcas, $estilo);
            $this->comprobarPhp($ruta, $contenido, $plantilla);

            $archivos[] = [
                'ruta' => $existente ?? $ruta,
                'contenido' => $contenido,
                'estado' => match (true) {
                    $existente === null => 'nuevo',
                    $forzar => 'reemplazado',
                    default => 'existe',
                },
            ];
        }

        foreach ($definicion['inserciones'] ?? [] as $insercion) {
            if ($archivo = $this->insertar($insercion, $marcas, $estilo)) {
                $archivos[] = $archivo;
            }
        }

        return $archivos;
    }

    /** @param  list<array{ruta: string, contenido: string, estado: string}>  $archivos */
    public function escribir(array $archivos): void
    {
        foreach ($archivos as $archivo) {
            if ($archivo['estado'] === 'existe') {
                continue;
            }
            $ruta = "{$this->base}/{$archivo['ruta']}";
            $this->disco->ensureDirectoryExists(dirname($ruta));
            $this->disco->put($ruta, $archivo['contenido']);
        }
    }

    /**
     * Todos los marcadores que pueden usar las plantillas.
     *
     * @param  list<Campo>  $campos
     * @return array<string, string>
     */
    private function marcas(Nombres $nombres, array $campos, string $estilo): array
    {
        $relaciones = array_values(array_filter($campos, fn (Campo $c) => $c->esRelacion()));
        $tablas = $etiquetas = [];
        foreach ($relaciones as $campo) {
            [$tablas[$campo->nombre], $etiquetas[$campo->nombre]] = $this->relacionado($campo, $nombres, $campos);
        }

        $lineas = fn (callable $fn, ?array $de = null) => implode("\n", array_filter(array_map($fn, $de ?? $campos)));
        $enums = array_filter($campos, fn (Campo $c) => $c->tipo === 'enum');
        $textos = array_filter($campos, fn (Campo $c) => in_array($c->tipo, ['string', 'email', 'text'], true));
        $enLista = array_filter($campos, fn (Campo $c) => $c->tipo !== 'text');
        $comparables = array_filter($campos, fn (Campo $c) => in_array($c->tipo, ['string', 'email', 'integer', 'enum', 'belongsTo'], true));
        $modelos = array_map(fn (Campo $c) => "App\\Models\\{$c->modelo()}", $relaciones);

        $reglas = $lineas(fn (Campo $c) => $c->reglas($nombres, $tablas[$c->nombre] ?? ''));

        return [
            'clase' => $nombres->clase,
            'variable' => $nombres->variable,
            'tabla' => $nombres->tabla,
            'ruta' => $nombres->ruta(),
            'singular' => $nombres->singular,
            'plural' => $nombres->plural,
            'fecha' => $this->fechaMigracion(),

            'columnas' => $lineas(fn (Campo $c) => $c->migracion($tablas[$c->nombre] ?? '')),
            'rellenables' => $lineas(fn (Campo $c) => "'{$c->columna()}',"),
            'casts' => $lineas(fn (Campo $c) => $c->cast()),
            'constantes' => $lineas(fn (Campo $c) => "public const {$c->constante()} = ['".implode("', '", $c->argumentos)."'];\n", $enums),
            'relaciones' => $lineas(fn (Campo $c) => "\npublic function {$c->relacion()}(): BelongsTo\n{\n    return \$this->belongsTo({$c->modelo()}::class, '{$c->columna()}');\n}", $relaciones),
            'busqueda' => $lineas(fn (Campo $c) => "->orWhereLike('{$c->nombre}', \"%{\$texto}%\")", $textos),
            'reglas' => $reglas,
            'etiquetas' => $lineas(fn (Campo $c) => "'{$c->columna()}' => '".$c->tituloEnFrase()."',"),
            'factory' => $lineas(fn (Campo $c) => $c->factory($nombres)),
            'campos_recurso' => $lineas(fn (Campo $c) => "'{$c->columna()}' => \$this->{$c->columna()},"),

            'usos_modelo' => $relaciones ? 'use Illuminate\Database\Eloquent\Relations\BelongsTo;' : '',
            'usos_controlador' => $this->usos([...$modelos, "App\\Models\\{$nombres->clase}"]),
            'usos_factory' => $this->usos([...$modelos, "App\\Models\\{$nombres->clase}"]),
            'usos_request' => $this->usos([
                ...($enums ? ["App\\Models\\{$nombres->clase}"] : []),
                'Illuminate\Foundation\Http\FormRequest',
                ...(str_contains($reglas, 'Rule::') ? ['Illuminate\Validation\Rule'] : []),
            ]),

            'con' => $relaciones ? "with(['".implode("', '", array_map(fn (Campo $c) => $c->relacion(), $relaciones))."'])->" : '',
            'opciones' => $lineas(fn (Campo $c) => "'{$c->variableOpciones()}' => {$c->modelo()}::orderBy('{$etiquetas[$c->nombre]}')->pluck('{$etiquetas[$c->nombre]}', 'id'),", $relaciones),
            'cabeceras' => $lineas(fn (Campo $c) => "<th>{$c->titulo()}</th>", $enLista),
            'celdas' => $lineas(fn (Campo $c) => '<td>'.$c->celda($nombres, $etiquetas[$c->nombre] ?? 'id').'</td>', $enLista),
            'total_columnas' => (string) (count($enLista) + 1),
            'controles' => rtrim(implode("\n", array_map(fn (Campo $c) => $this->control($c, $nombres, $estilo), $campos))),

            'obligatorios' => implode(', ', array_map(fn (Campo $c) => "'{$c->columna()}'", array_filter($campos, fn (Campo $c) => $c->esObligatorio()))),
            'comparables' => implode(', ', array_map(fn (Campo $c) => "'{$c->columna()}'", $comparables)),
        ];
    }

    private function control(Campo $campo, Nombres $nombres, string $estilo): string
    {
        return $this->rellenar('campos/'.$campo->control(), [
            'columna' => $campo->columna(),
            'etiqueta' => $campo->titulo(),
            'variable' => $nombres->variable,
            'clase' => $nombres->clase,
            'tipo' => $campo->tipoInput(),
            'atributos' => $campo->atributosInput(),
            'valor' => $campo->valorInput($nombres),
            'constante' => $campo->constante(),
            'opciones' => $campo->variableOpciones(),
            'requerido' => $campo->esObligatorio() ? ' required' : '',
        ], $estilo);
    }

    /**
     * Tabla y columna visible (nombre, título…) del modelo relacionado.
     *
     * @param  list<Campo>  $campos
     * @return array{0: string, 1: string}
     */
    private function relacionado(Campo $campo, Nombres $nombres, array $campos): array
    {
        if ($campo->modelo() === $nombres->clase) {
            if (! $campo->nullable) {
                throw new CrudException("«{$campo->nombre}» apunta al propio modelo: añade :nullable para poder crear el primer registro.");
            }

            return [$nombres->tabla, $campos[0]->columna()];
        }

        $clase = "App\\Models\\{$campo->modelo()}";
        if (! class_exists($clase) || ! is_subclass_of($clase, Model::class)) {
            throw new CrudException("«{$campo->nombre}» necesita el modelo {$clase}. Créalo antes: php artisan crear:crud {$campo->modelo()}");
        }

        $modelo = new $clase;

        return [$modelo->getTable(), $modelo->getFillable()[0] ?? $modelo->getKeyName()];
    }

    /** @param  array<string, string>  $marcas */
    private function rellenar(string $plantilla, array $marcas, string $estilo): string
    {
        foreach (array_unique([$estilo, $this->config['estilo_base']]) as $carpeta) {
            $archivo = "{$this->config['plantillas']}/{$carpeta}/{$plantilla}.stub";
            if ($this->disco->exists($archivo)) {
                return Plantilla::rellenar($this->disco->get($archivo), $marcas, "{$carpeta}/{$plantilla}.stub");
            }
        }

        throw new CrudException("Falta la plantilla {$plantilla}.stub en el estilo «{$estilo}».");
    }

    /**
     * Añade una línea (ruta, enlace de menú) encima de la marca, sin repetirla.
     *
     * @param  array{archivo: string, marca: string, plantilla: string, huella: string}  $insercion
     * @param  array<string, string>  $marcas
     */
    private function insertar(array $insercion, array $marcas, string $estilo): ?array
    {
        $ruta = "{$this->base}/{$insercion['archivo']}";
        $actual = $this->disco->exists($ruta) ? $this->disco->get($ruta) : '';
        $texto = trim($this->rellenar($insercion['plantilla'], $marcas, $estilo));

        // Se busca un fragmento corto: Pint u otro editor pueden haber reescrito el resto de la línea.
        if (str_contains($actual, Plantilla::rellenar($insercion['huella'], $marcas, 'config/crud.php'))) {
            return null;
        }
        if (substr_count($actual, $insercion['marca']) !== 1) {
            throw new CrudException("{$insercion['archivo']} debe contener una vez el comentario «{$insercion['marca']}»: ahí se añade el código.");
        }

        $nuevo = preg_replace_callback(
            '/^([ \t]*)'.preg_quote($insercion['marca'], '/').'/m',
            fn (array $m) => preg_replace('/^(?=.)/m', $m[1], $texto)."\n".$m[0],
            $actual
        );
        $this->comprobarPhp($insercion['archivo'], $nuevo, $insercion['plantilla']);

        return ['ruta' => $insercion['archivo'], 'contenido' => $nuevo, 'estado' => 'modificado'];
    }

    private function comprobarPhp(string $ruta, string $contenido, string $plantilla): void
    {
        if (! str_ends_with($ruta, '.php') || str_ends_with($ruta, '.blade.php')) {
            return;
        }

        try {
            PhpToken::tokenize($contenido, TOKEN_PARSE);
        } catch (ParseError $e) {
            throw new CrudException("La plantilla {$plantilla}.stub genera PHP no válido (línea {$e->getLine()}): {$e->getMessage()}. No se ha escrito nada.");
        }
    }

    private function migracionExistente(Nombres $nombres): ?string
    {
        $archivos = $this->disco->glob("{$this->base}/database/migrations/*_create_{$nombres->tabla}_table.php");

        return $archivos ? 'database/migrations/'.basename($archivos[0]) : null;
    }

    /** Fecha libre: dos CRUD creados en el mismo segundo deben migrar en orden. */
    private function fechaMigracion(): string
    {
        $momento = now();
        while ($this->disco->glob("{$this->base}/database/migrations/{$momento->format('Y_m_d_His')}_*")) {
            $momento = $momento->addSecond();
        }

        return $momento->format('Y_m_d_His');
    }

    /** @param  list<string>  $clases */
    private function usos(array $clases): string
    {
        $clases = array_unique($clases);
        sort($clases);

        return implode("\n", array_map(fn (string $c) => "use {$c};", $clases));
    }
}
