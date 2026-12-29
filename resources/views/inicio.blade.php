@extends('layouts.app')

@section('content')
<div class="card card-body shadow-sm border-0">
    <h1 class="h3">Generador de CRUD</h1>
    <p>Los módulos del menú se han creado con un solo comando. Prueba a crear el tuyo:</p>
    <pre class="bg-dark text-light rounded p-3 mb-3"><code>php artisan crear:crud Proveedor --campos="nombre:string(120), correo:email:unique, activo:boolean" --migrar</code></pre>
    <p class="mb-0 text-secondary">Las plantillas están en <code>stubs/crud</code> y la lista de archivos que se generan en <code>config/crud.php</code>.</p>
</div>
@endsection
