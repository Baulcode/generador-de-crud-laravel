<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'decimal' => 'El campo :attribute admite :decimal decimales.',
    'boolean' => 'El campo :attribute debe ser sí o no.',
    'date' => 'El campo :attribute debe ser una fecha válida.',
    'in' => 'La opción elegida en :attribute no es válida.',
    'exists' => 'El valor elegido en :attribute no existe.',
    'unique' => 'El valor de :attribute ya está registrado.',
    'min' => ['numeric' => 'El campo :attribute debe ser como mínimo :min.'],
    'max' => [
        'numeric' => 'El campo :attribute debe ser como máximo :max.',
        'string' => 'El campo :attribute no debe superar los :max caracteres.',
    ],
];
