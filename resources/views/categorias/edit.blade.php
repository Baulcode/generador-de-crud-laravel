@extends('layouts.app')

@section('title', 'Editar: Categoría')

@section('content')
<h1 class="h3 mb-3">Editar: Categoría</h1>

<form method="POST" action="{{ route('categorias.update', $categoria) }}" class="card card-body shadow-sm border-0">
    @csrf
    @method('PUT')
    @include('categorias._formulario')
</form>
@endsection
