<?php

namespace App\Crud;

use Illuminate\Support\Str;

/**
 * Todos los nombres que derivan de la clase: tabla, variable, etiquetas…
 *
 * Laravel pluraliza en inglés (Proveedor → proveedors). Aquí se aplica la regla del español
 * y, si una palabra es irregular, se indica con --tabla.
 */
final readonly class Nombres
{
    public string $clase;

    public string $variable;

    public string $tabla;

    public string $singular;

    public string $plural;

    public function __construct(string $clase, ?string $tabla = null, ?string $singular = null, ?string $plural = null)
    {
        if (! preg_match('/^[A-Z][A-Za-z0-9]*$/', $clase)) {
            throw new CrudException("El modelo «{$clase}» debe ir en StudlyCase y sin acentos: Producto, OrdenCompra…");
        }

        $this->clase = $clase;
        $this->variable = Str::camel($clase);
        $this->tabla = $tabla ?: self::pluralizar(Str::snake($clase));

        if (! preg_match('/^[a-z][a-z0-9_]*$/', $this->tabla)) {
            throw new CrudException("El nombre de tabla «{$this->tabla}» no es válido: usa minúsculas y guiones bajos.");
        }

        foreach (array_filter([$singular, $plural]) as $texto) {
            if (! preg_match('/^[\pL\pN .-]+$/u', $texto)) {
                throw new CrudException("El texto «{$texto}» solo admite letras, números, espacios, puntos y guiones.");
            }
        }

        $this->singular = $singular ?: Str::ucfirst(str_replace('_', ' ', Str::snake($clase)));
        $this->plural = $plural ?: Str::ucfirst(str_replace('_', ' ', $this->tabla));
    }

    /** Plural en español: vocal + s, z → ces, consonante + es. */
    public static function pluralizar(string $palabra): string
    {
        return match (true) {
            (bool) preg_match('/[aeiou]$/', $palabra) => $palabra.'s',
            str_ends_with($palabra, 'z') => substr($palabra, 0, -1).'ces',
            str_ends_with($palabra, 's') => $palabra,
            default => $palabra.'es',
        };
    }

    /** Segmento de la URL: ordenes_compra → ordenes-compra. */
    public function ruta(): string
    {
        return str_replace('_', '-', $this->tabla);
    }
}
