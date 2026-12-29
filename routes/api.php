<?php

use Illuminate\Support\Facades\Route;

Route::apiResource('productos', App\Http\Controllers\Api\ProductoController::class)
    ->names('api.productos')->parameters(['productos' => 'producto']);
// crud:rutas
