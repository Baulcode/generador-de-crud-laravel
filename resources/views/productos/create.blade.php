@extends('layouts.app')

@section('title', 'Crear: Producto')

@section('content')
<h1 class="h3 mb-3">Crear: Producto</h1>

<form method="POST" action="{{ route('productos.store') }}" class="card card-body shadow-sm border-0">
    @csrf
    @include('productos._formulario')
</form>
@endsection
