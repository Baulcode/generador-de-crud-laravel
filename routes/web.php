<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'inicio')->name('inicio');

Route::resource('categorias', App\Http\Controllers\CategoriaController::class)
    ->names('categorias')->parameters(['categorias' => 'categoria'])->except('show');
Route::resource('productos', App\Http\Controllers\ProductoController::class)
    ->names('productos')->parameters(['productos' => 'producto'])->except('show');
// crud:rutas
