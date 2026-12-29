<?php

namespace App\Crud;

use Illuminate\Support\Str;

/** Un campo del CRUD y cómo se traduce a cada archivo generado. */
final readonly class Campo
{
    public const TIPOS = ['string', 'email', 'text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'enum', 'belongsTo'];

    /**
     * @param  list<string>  $argumentos  lo que va entre paréntesis: decimal(10,2) → ['10', '2']
     */
    public function __construct(
        public string $nombre,
        public string $tipo,
        public array $argumentos = [],
        public bool $nullable = false,
        public bool $unique = false,
        public ?string $min = null,
        public ?string $max = null,
        public ?string $etiqueta = null,
    ) {}

    public function esRelacion(): bool
    {
        return $this->tipo === 'belongsTo';
    }

    public function esNumero(): bool
    {
        return in_array($this->tipo, ['integer', 'decimal'], true);
    }

    /** Los booleanos no son obligatorios: si no llegan, vale el default de la tabla. */
    public function esObligatorio(): bool
    {
        return ! $this->nullable && $this->tipo !== 'boolean';
    }

    public function columna(): string
    {
        return $this->esRelacion() ? $this->nombre.'_id' : $this->nombre;
    }

    public function titulo(): string
    {
        return $this->etiqueta ?? Str::ucfirst(str_replace('_', ' ', $this->nombre));
    }

    /** Para los mensajes de error: «precio», pero las siglas (SKU, RUC) se quedan igual. */
    public function tituloEnFrase(): string
    {
        return mb_strtoupper($this->titulo()) === $this->titulo() ? $this->titulo() : mb_strtolower($this->titulo());
    }

    /** Clase del modelo relacionado: categoria → Categoria, autor:belongsTo(User) → User. */
    public function modelo(): string
    {
        return $this->argumentos[0] ?? Str::studly($this->nombre);
    }

    public function relacion(): string
    {
        return Str::camel($this->nombre);
    }

    /** Variable de la vista con las opciones del select. */
    public function variableOpciones(): string
    {
        return 'opciones'.Str::studly($this->nombre);
    }

    /** Constante del modelo con los valores de un enum. */
    public function constante(): string
    {
        return Str::upper($this->nombre).'_OPCIONES';
    }

    public function longitud(): int
    {
        return $this->tipo === 'email' ? 255 : (int) ($this->argumentos[0] ?? 255);
    }

    public function decimales(): int
    {
        return (int) ($this->argumentos[1] ?? 2);
    }

    /** Mayor valor que cabe en la columna: evita el error 500 de MySQL «Out of range». */
    public function maximo(): string
    {
        if ($this->max !== null) {
            return $this->max;
        }
        if ($this->tipo === 'integer') {
            return '2147483647';
        }

        $enteros = str_repeat('9', max(0, (int) ($this->argumentos[0] ?? 10) - $this->decimales())) ?: '0';

        return $this->decimales() > 0 ? $enteros.'.'.str_repeat('9', $this->decimales()) : $enteros;
    }

    public function migracion(string $tablaRelacionada = ''): string
    {
        $columna = match ($this->tipo) {
            'string' => "string('{$this->nombre}'".($this->longitud() === 255 ? ')' : ", {$this->longitud()})"),
            'email' => "string('{$this->nombre}')",
            'text' => "text('{$this->nombre}')",
            'integer' => "integer('{$this->nombre}')",
            'decimal' => "decimal('{$this->nombre}', ".($this->argumentos[0] ?? 10).", {$this->decimales()})",
            'boolean' => "boolean('{$this->nombre}')->default(false)",
            'date' => "date('{$this->nombre}')",
            'datetime' => "dateTime('{$this->nombre}')",
            'enum' => "string('{$this->nombre}', 50)",
            'belongsTo' => "foreignId('{$this->columna()}')",
        };

        // nullable() va antes de constrained(): después ya no afecta a la columna.
        $columna .= $this->nullable ? '->nullable()' : '';
        $columna .= $this->unique ? '->unique()' : '';
        if ($this->esRelacion()) {
            $columna .= "->constrained('{$tablaRelacionada}')".($this->nullable ? '->nullOnDelete()' : '->restrictOnDelete()');
        }

        return "\$table->{$columna};";
    }

    public function reglas(Nombres $nombres, string $tablaRelacionada = ''): string
    {
        $reglas = match (true) {
            $this->tipo === 'boolean' => [],
            $this->nullable => ["'nullable'"],
            default => ["'required'"],
        };

        $reglas = [...$reglas, ...match ($this->tipo) {
            'string' => ["'string'", "'max:{$this->longitud()}'"],
            'email' => ["'string'", "'email'", "'max:255'"],
            'text' => ["'string'"],
            'integer' => ["'integer'"],
            'decimal' => ["'numeric'", "'decimal:0,{$this->decimales()}'"],
            'boolean' => ["'boolean'"],
            'date', 'datetime' => ["'date'"],
            'enum' => ["Rule::in({$nombres->clase}::{$this->constante()})"],
            'belongsTo' => ["Rule::exists('{$tablaRelacionada}', 'id')"],
        }];

        if ($this->esNumero()) {
            $reglas[] = "'min:".($this->min ?? '-'.($this->tipo === 'integer' ? '2147483648' : ltrim($this->maximo(), '-')))."'";
            $reglas[] = "'max:{$this->maximo()}'";
        }
        if ($this->unique) {
            $reglas[] = "Rule::unique('{$nombres->tabla}', '{$this->columna()}')->ignore(\$this->route('{$nombres->variable}'))";
        }

        return "'{$this->columna()}' => [".implode(', ', $reglas).'],';
    }

    public function cast(): ?string
    {
        $cast = match ($this->tipo) {
            'integer' => 'integer',
            'decimal' => "decimal:{$this->decimales()}",
            'boolean' => 'boolean',
            'date' => 'date',
            'datetime' => 'datetime',
            default => null,
        };

        return $cast ? "'{$this->columna()}' => '{$cast}'," : null;
    }

    public function factory(Nombres $nombres): string
    {
        $fake = 'fake()'.($this->unique ? '->unique()' : '');
        $min = $this->min ?? (string) min(1, (float) $this->maximo());
        // Un rango razonable, sin salirse del máximo permitido.
        $max = (string) min((float) $this->maximo(), (float) $min + 1000);

        $valor = match ($this->tipo) {
            'string' => $this->longitud() >= 50
                ? "{$fake}->words(3, true)"
                : "{$fake}->bothify('".str_pad('', min(8, $this->longitud()), '?##?##?#')."')",
            'email' => "{$fake}->safeEmail()",
            'text' => "{$fake}->paragraph()",
            'integer' => "{$fake}->numberBetween({$min}, {$max})",
            'decimal' => "{$fake}->randomFloat({$this->decimales()}, {$min}, {$max})",
            'boolean' => "{$fake}->boolean()",
            'date' => "{$fake}->date()",
            'datetime' => "{$fake}->dateTime()->format('Y-m-d H:i:s')",
            'enum' => "{$fake}->randomElement({$nombres->clase}::{$this->constante()})",
            // Una relación con el propio modelo crearía registros sin fin.
            'belongsTo' => $this->modelo() === $nombres->clase ? 'null' : "{$this->modelo()}::factory()",
        };

        return "'{$this->columna()}' => {$valor},";
    }

    /** Expresión Blade que muestra el valor en el listado. */
    public function celda(Nombres $nombres, string $etiquetaRelacion = 'id'): string
    {
        $valor = "\${$nombres->variable}->{$this->nombre}";

        return match ($this->tipo) {
            'boolean' => "{{ {$valor} ? 'Sí' : 'No' }}",
            'date' => "{{ {$valor}?->format('d/m/Y') }}",
            'datetime' => "{{ {$valor}?->format('d/m/Y H:i') }}",
            'enum' => "{{ Str::headline({$valor} ?? '') }}",
            'belongsTo' => "{{ \${$nombres->variable}->{$this->relacion()}?->{$etiquetaRelacion} }}",
            default => "{{ {$valor} }}",
        };
    }

    /** Plantilla de stubs/crud/{estilo}/campos que pinta el control del formulario. */
    public function control(): string
    {
        return match ($this->tipo) {
            'text' => 'textarea',
            'boolean' => 'casilla',
            'enum' => 'lista',
            'belongsTo' => 'relacion',
            default => 'input',
        };
    }

    public function tipoInput(): string
    {
        return match ($this->tipo) {
            'email' => 'email',
            'integer', 'decimal' => 'number',
            'date' => 'date',
            'datetime' => 'datetime-local',
            default => 'text',
        };
    }

    public function atributosInput(): string
    {
        $atributos = match ($this->tipo) {
            'string', 'email' => ["maxlength=\"{$this->longitud()}\""],
            'decimal' => ['step="'.($this->decimales() > 0 ? '0.'.str_repeat('0', $this->decimales() - 1).'1' : '1').'"'],
            default => [],
        };
        if ($this->esNumero() && $this->min !== null) {
            $atributos[] = "min=\"{$this->min}\"";
        }
        if ($this->esNumero() && $this->max !== null) {
            $atributos[] = "max=\"{$this->max}\"";
        }
        if ($this->esObligatorio()) {
            $atributos[] = 'required';
        }

        return $atributos ? ' '.implode(' ', $atributos) : '';
    }

    /** Valor actual para el input: las fechas necesitan el formato que entiende el navegador. */
    public function valorInput(Nombres $nombres): string
    {
        $valor = "\${$nombres->variable}->{$this->nombre}";

        return match ($this->tipo) {
            'date' => "{$valor}?->format('Y-m-d')",
            'datetime' => "{$valor}?->format('Y-m-d\\TH:i')",
            default => $valor,
        };
    }
}
