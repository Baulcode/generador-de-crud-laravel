<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductoRequest;
use App\Http\Resources\ProductoResource;
use App\Models\Producto;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return ProductoResource::collection(
            Producto::buscar($request->string('buscar')->trim()->value())->latest('id')->paginate(15)->withQueryString()
        );
    }

    public function store(ProductoRequest $request): JsonResponse
    {
        // refresh() trae los valores por defecto que pone la base de datos.
        $producto = Producto::create($request->validated())->refresh();

        return ProductoResource::make($producto)->response()->setStatusCode(201);
    }

    public function show(Producto $producto): ProductoResource
    {
        return ProductoResource::make($producto);
    }

    public function update(ProductoRequest $request, Producto $producto): ProductoResource
    {
        $producto->update($request->validated());

        return ProductoResource::make($producto);
    }

    public function destroy(Producto $producto): JsonResponse|Response
    {
        try {
            $producto->delete();
        } catch (QueryException $e) {
            // SQLSTATE 23xxx: otra tabla todavía usa este registro.
            throw_unless(str_starts_with((string) $e->getCode(), '23'), $e);

            return response()->json(['message' => 'No se puede eliminar: hay otros registros que dependen de este.'], 409);
        }

        return response()->noContent();
    }
}
