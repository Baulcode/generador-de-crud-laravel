<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    use HasFactory;

    public const ESTADO_OPCIONES = ['borrador', 'publicado', 'agotado'];

    protected $table = 'productos';

    protected $fillable = [
        'nombre',
        'sku',
        'categoria_id',
        'precio',
        'stock',
        'estado',
        'disponible_desde',
        'descripcion',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'disponible_desde' => 'date',
        ];
    }

    /** Filtra el listado por los campos de texto. */
    public function scopeBuscar(Builder $query, ?string $texto): void
    {
        $query->when($texto, fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->orWhereLike('nombre', "%{$texto}%")
            ->orWhereLike('sku', "%{$texto}%")
            ->orWhereLike('descripcion', "%{$texto}%")
        ));
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }
}
