<?php

namespace App\Http\Requests;

use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    /** Cambia esto por tu Policy cuando el CRUD tenga permisos. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'sku' => ['required', 'string', 'max:20', Rule::unique('productos', 'sku')->ignore($this->route('producto'))],
            'categoria_id' => ['required', Rule::exists('categorias', 'id')],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'estado' => ['required', Rule::in(Producto::ESTADO_OPCIONES)],
            'disponible_desde' => ['nullable', 'date'],
            'descripcion' => ['nullable', 'string'],
        ];
    }

    /** Nombres legibles para los mensajes de error. */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'sku' => 'SKU',
            'categoria_id' => 'categoría',
            'precio' => 'precio',
            'stock' => 'stock',
            'estado' => 'estado',
            'disponible_desde' => 'disponible desde',
            'descripcion' => 'descripción',
        ];
    }
}
