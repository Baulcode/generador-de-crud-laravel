<?php

namespace App\Crud;

/**
 * Convierte el texto de --campos en objetos Campo:
 *
 *   nombre:string(120), sku:string(20):unique, precio:decimal(10,2):min(0),
 *   estado:enum(borrador,publicado), categoria:belongsTo:nullable
 */
final class AnalizadorCampos
{
    private const RESERVADOS = ['id', 'created_at', 'updated_at'];

    /** @return list<Campo> */
    public static function analizar(string $texto): array
    {
        $campos = [];
        foreach (self::dividir($texto, ',') as $definicion) {
            $campo = self::campo($definicion);
            if (isset($campos[$campo->columna()])) {
                throw new CrudException("El campo «{$campo->nombre}» está repetido.");
            }
            $campos[$campo->columna()] = $campo;
        }

        if ($campos === []) {
            throw new CrudException('Indica al menos un campo: --campos="nombre:string, precio:decimal(10,2)"');
        }
        if (! array_filter($campos, fn (Campo $c) => $c->esObligatorio())) {
            throw new CrudException('Al menos un campo debe ser obligatorio (ni nullable ni boolean).');
        }

        return array_values($campos);
    }

    private static function campo(string $definicion): Campo
    {
        $partes = self::dividir($definicion, ':');
        $nombre = array_shift($partes);

        if (! preg_match('/^[a-z][a-z0-9_]*$/', $nombre)) {
            throw new CrudException("El campo «{$nombre}» no es válido: usa minúsculas, números y guiones bajos.");
        }
        if (in_array($nombre, self::RESERVADOS, true)) {
            throw new CrudException("El campo «{$nombre}» ya lo crea Laravel: quítalo de la lista.");
        }

        [$tipo, $argumentos] = self::parte($partes ? array_shift($partes) : 'string');
        self::validarTipo($nombre, $tipo, $argumentos);

        $opciones = [];
        foreach ($partes as $parte) {
            [$modificador, $valores] = self::parte($parte);
            $opciones[$modificador] = match ($modificador) {
                'nullable', 'unique' => true,
                'min', 'max' => is_numeric($valores[0] ?? null) && in_array($tipo, ['integer', 'decimal'], true)
                    ? $valores[0]
                    : throw new CrudException("«{$modificador}» en «{$nombre}» necesita un número y un campo integer o decimal."),
                'etiqueta' => self::etiqueta($nombre, implode(', ', $valores)),
                default => throw new CrudException("Modificador desconocido en «{$nombre}»: {$modificador}. Usa nullable, unique, min(n), max(n) o etiqueta(texto)."),
            };
        }

        if (isset($opciones['unique']) && in_array($tipo, ['text', 'boolean', 'enum'], true)) {
            throw new CrudException("«{$nombre}» no puede ser unique: es un campo {$tipo}.");
        }

        $campo = new Campo($nombre, $tipo, $argumentos, ...$opciones);
        if ($campo->esNumero() && $campo->min !== null && (float) $campo->min > (float) $campo->maximo()) {
            throw new CrudException("En «{$nombre}» el mínimo es mayor que el máximo.");
        }

        return $campo;
    }

    /** @param  list<string>  $argumentos */
    private static function validarTipo(string $nombre, string $tipo, array $argumentos): void
    {
        if (! in_array($tipo, Campo::TIPOS, true)) {
            throw new CrudException("Tipo desconocido en «{$nombre}»: {$tipo}. Disponibles: ".implode(', ', Campo::TIPOS).'.');
        }

        $valido = match ($tipo) {
            'string' => $argumentos === [] || (count($argumentos) === 1 && ctype_digit($argumentos[0]) && $argumentos[0] >= 1 && $argumentos[0] <= 255),
            'decimal' => $argumentos === [] || (count($argumentos) === 2 && ctype_digit(implode('', $argumentos)) && $argumentos[0] >= $argumentos[1] && $argumentos[0] >= 1),
            'enum' => $argumentos !== [] && ! preg_grep('/^[A-Za-z0-9_-]{1,50}$/', $argumentos, PREG_GREP_INVERT),
            'belongsTo' => $argumentos === [] || (count($argumentos) === 1 && preg_match('/^[A-Z][A-Za-z0-9]*$/', $argumentos[0])),
            default => $argumentos === [],
        };

        if (! $valido) {
            throw new CrudException("Los argumentos de «{$nombre}:{$tipo}» no son válidos. Ejemplos: string(120), decimal(10,2), enum(borrador,publicado), belongsTo(User).");
        }
    }

    /** La etiqueta acaba dentro de cadenas PHP y HTML: solo letras, números y signos inofensivos. */
    private static function etiqueta(string $nombre, string $texto): string
    {
        return preg_match('/^[\pL\pN .,°%\/-]+$/u', $texto)
            ? $texto
            : throw new CrudException("La etiqueta de «{$nombre}» solo admite letras, números, espacios y . , ° % / -");
    }

    /** @return array{0: string, 1: list<string>} «decimal(10,2)» → ['decimal', ['10', '2']] */
    private static function parte(string $texto): array
    {
        if (! preg_match('/^([A-Za-z]+)(?:\((.*)\))?$/u', $texto, $m)) {
            throw new CrudException("No entiendo «{$texto}». Ejemplo: precio:decimal(10,2):nullable");
        }

        return [$m[1], isset($m[2]) ? array_map('trim', explode(',', $m[2])) : []];
    }

    /** Divide por el separador sin romper lo que va entre paréntesis. */
    private static function dividir(string $texto, string $separador): array
    {
        $partes = preg_split('/'.$separador.'(?![^()]*\))/', $texto);

        return array_values(array_filter(array_map('trim', $partes), fn ($p) => $p !== ''));
    }
}
