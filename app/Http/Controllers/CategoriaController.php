<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(Request $request): View
    {
        $registros = Categoria::buscar($request->string('buscar')->trim()->value())
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('categorias.index', compact('registros'));
    }

    public function create(): View
    {
        return view('categorias.create', ['categoria' => new Categoria, ...$this->opciones()]);
    }

    public function store(CategoriaRequest $request): RedirectResponse
    {
        Categoria::create($request->validated());

        return to_route('categorias.index')->with('ok', 'Registro creado correctamente.');
    }

    public function edit(Categoria $categoria): View
    {
        return view('categorias.edit', ['categoria' => $categoria, ...$this->opciones()]);
    }

    public function update(CategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $categoria->update($request->validated());

        return to_route('categorias.index')->with('ok', 'Cambios guardados correctamente.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        try {
            $categoria->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23xxx: otra tabla todavía usa este registro.
            throw_unless(str_starts_with((string) $e->getCode(), '23'), $e);

            return back()->with('error', 'No se puede eliminar: hay otros registros que dependen de este.');
        }

        return to_route('categorias.index')->with('ok', 'Registro eliminado.');
    }

    /** Listas para los desplegables del formulario. */
    private function opciones(): array
    {
        return [
        ];
    }
}
