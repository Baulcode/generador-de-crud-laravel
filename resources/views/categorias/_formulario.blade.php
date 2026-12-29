<div class="row g-3">
    <div class="col-md-6">
        <label for="nombre" class="form-label">Nombre</label>
        <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $categoria->nombre) }}" class="form-control @error('nombre') is-invalid @enderror" maxlength="80" required>
        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="descripcion" class="form-label">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="4" class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $categoria->descripcion) }}</textarea>
        @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <input type="hidden" name="activa" value="0">
        <div class="form-check form-switch">
            <input type="checkbox" id="activa" name="activa" value="1" class="form-check-input" @checked(old('activa', $categoria->activa))>
            <label for="activa" class="form-check-label">Activa</label>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button class="btn btn-primary">Guardar</button>
    <a href="{{ route('categorias.index') }}" class="btn btn-light">Cancelar</a>
</div>
