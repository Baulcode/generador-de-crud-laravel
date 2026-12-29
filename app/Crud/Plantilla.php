<?php

namespace App\Crud;

/**
 * Rellena un stub. Los marcadores son [[ nombre ]] y no {{ nombre }} para poder escribir
 * Blade normal dentro de las plantillas de las vistas.
 */
final class Plantilla
{
    /** @param  array<string, string>  $marcas */
    public static function rellenar(string $stub, array $marcas, string $origen = 'stub'): string
    {
        $stub = str_replace("\r\n", "\n", $stub);

        $valor = function (string $marca) use ($marcas, $origen): string {
            return $marcas[$marca] ?? throw new CrudException("Marcador desconocido [[ {$marca} ]] en {$origen}.");
        };

        // Marcador solo en su línea: se respeta la sangría en cada línea, y si está vacío la línea desaparece.
        $stub = preg_replace_callback('/^([ \t]*)\[\[ (\w+) \]\][ \t]*\n/m', function (array $m) use ($valor) {
            $texto = $valor($m[2]);
            if ($texto === '') {
                return '';
            }

            return preg_replace('/^(?=.)/m', $m[1], $texto)."\n";
        }, $stub);

        return preg_replace_callback('/\[\[ (\w+) \]\]/', fn (array $m) => $valor($m[1]), $stub);
    }
}
