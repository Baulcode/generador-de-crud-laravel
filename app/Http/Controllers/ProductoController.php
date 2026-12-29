<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductoRequest;
use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $registros = Producto::with(['categoria'])->buscar($request->string('buscar')->trim()->value())
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('productos.index', compact('registros'));
    }

    public function create(): View
    {
        return view('productos.create', ['producto' => new Producto, ...$this->opciones()]);
    }

    public function store(ProductoRequest $request): RedirectResponse
    {
        Producto::create($request->validated());

        return to_route('productos.index')->with('ok', 'Registro creado correctamente.');
    }

    public function edit(Producto $producto): View
    {
        return view('productos.edit', ['producto' => $producto, ...$this->opciones()]);
    }

    public function update(ProductoRequest $request, Producto $producto): RedirectResponse
    {
        $producto->update($request->validated());

        return to_route('productos.index')->with('ok', 'Cambios guardados correctamente.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        try {
            $producto->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23xxx: otra tabla todavía usa este registro.
            throw_unless(str_starts_with((string) $e->getCode(), '23'), $e);

            return back()->with('error', 'No se puede eliminar: hay otros registros que dependen de este.');
        }

        return to_route('productos.index')->with('ok', 'Registro eliminado.');
    }

    /** Listas para los desplegables del formulario. */
    private function opciones(): array
    {
        return [
            'opcionesCategoria' => Categoria::orderBy('nombre')->pluck('nombre', 'id'),
        ];
    }
}
