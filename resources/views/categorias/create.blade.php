@extends('layouts.app')

@section('title', 'Crear: Categoría')

@section('content')
<h1 class="h3 mb-3">Crear: Categoría</h1>

<form method="POST" action="{{ route('categorias.store') }}" class="card card-body shadow-sm border-0">
    @csrf
    @include('categorias._formulario')
</form>
@endsection
