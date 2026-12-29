<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    /** Filtra el listado por los campos de texto. */
    public function scopeBuscar(Builder $query, ?string $texto): void
    {
        $query->when($texto, fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->orWhereLike('nombre', "%{$texto}%")
            ->orWhereLike('descripcion', "%{$texto}%")
        ));
    }
}
