<div class="row g-3">
    <div class="col-md-6">
        <label for="nombre" class="form-label">Nombre</label>
        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $producto->nombre) }}" class="form-control @error('nombre') is-invalid @enderror" maxlength="120" required>
        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="sku" class="form-label">SKU</label>
        <input type="text" id="sku" name="sku" value="{{ old('sku', $producto->sku) }}" class="form-control @error('sku') is-invalid @enderror" maxlength="20" required>
        @error('sku') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="categoria_id" class="form-label">Categoría</label>
        <select id="categoria_id" name="categoria_id" class="form-select @error('categoria_id') is-invalid @enderror" required>
            <option value="">Selecciona…</option>
            @foreach ($opcionesCategoria as $id => $texto)
                <option value="{{ $id }}" @selected((string) old('categoria_id', $producto->categoria_id) === (string) $id)>{{ $texto }}</option>
            @endforeach
        </select>
        @error('categoria_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="precio" class="form-label">Precio</label>
        <input type="number" id="precio" name="precio" value="{{ old('precio', $producto->precio) }}" class="form-control @error('precio') is-invalid @enderror" step="0.01" min="0" required>
        @error('precio') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="stock" class="form-label">Stock</label>
        <input type="number" id="stock" name="stock" value="{{ old('stock', $producto->stock) }}" class="form-control @error('stock') is-invalid @enderror" min="0" required>
        @error('stock') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="estado" class="form-label">Estado</label>
        <select id="estado" name="estado" class="form-select @error('estado') is-invalid @enderror" required>
            <option value="">Selecciona…</option>
            @foreach (App\Models\Producto::ESTADO_OPCIONES as $opcion)
                <option value="{{ $opcion }}" @selected(old('estado', $producto->estado) === $opcion)>{{ Str::headline($opcion) }}</option>
            @endforeach
        </select>
        @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="disponible_desde" class="form-label">Disponible desde</label>
        <input type="date" id="disponible_desde" name="disponible_desde" value="{{ old('disponible_desde', $producto->disponible_desde?->format('Y-m-d')) }}" class="form-control @error('disponible_desde') is-invalid @enderror">
        @error('disponible_desde') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="descripcion" class="form-label">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="4" class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $producto->descripcion) }}</textarea>
        @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary">Guardar</button>
    <a href="{{ route('productos.index') }}" class="btn btn-light">Cancelar</a>
</div>
