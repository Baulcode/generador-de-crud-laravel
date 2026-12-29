@extends('layouts.app')

@section('title', 'Productos')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Productos</h1>
    <a href="{{ route('productos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Crear</a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body border-bottom">
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar…" aria-label="Buscar">
            <button class="btn btn-outline-secondary">Buscar</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>SKU</th>
                    <th>Categoría</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Estado</th>
                    <th>Disponible desde</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registros as $producto)
                    <tr>
                        <td>{{ $producto->nombre }}</td>
                        <td>{{ $producto->sku }}</td>
                        <td>{{ $producto->categoria?->nombre }}</td>
                        <td>{{ $producto->precio }}</td>
                        <td>{{ $producto->stock }}</td>
                        <td>{{ Str::headline($producto->estado ?? '') }}</td>
                        <td>{{ $producto->disponible_desde?->format('d/m/Y') }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            <form method="POST" action="{{ route('productos.destroy', $producto) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este registro?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-4">No hay registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $registros->links() }}</div>
@endsection
