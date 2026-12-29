@extends('layouts.app')

@section('title', 'Editar: Producto')

@section('content')
<h1 class="h3 mb-3">Editar: Producto</h1>

<form method="POST" action="{{ route('productos.update', $producto) }}" class="card card-body shadow-sm border-0">
    @csrf
    @method('PUT')
    @include('productos._formulario')
</form>
@endsection
