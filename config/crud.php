<?php

/*
 * Configuración de «php artisan crear:crud».
 *
 * Un «estilo» es una lista de archivos a generar: plantilla => destino. Cambia los textos de
 * stubs/crud/{estilo} para que el código salga como tú lo escribes, o añade aquí más archivos
 * (una Policy, un Service…). Los marcadores disponibles están en el README.
 */
return [

    'estilo' => 'web',

    // Si un estilo no tiene una plantilla, se usa la de este otro.
    'estilo_base' => 'web',

    'plantillas' => base_path('stubs/crud'),

    'estilos' => [

        // Controlador con vistas Blade + Bootstrap 5
        'web' => [
            'archivos' => [
                'modelo' => 'app/Models/[[ clase ]].php',
                'migracion' => 'database/migrations/[[ fecha ]]_create_[[ tabla ]]_table.php',
                'factory' => 'database/factories/[[ clase ]]Factory.php',
                'request' => 'app/Http/Requests/[[ clase ]]Request.php',
                'controlador' => 'app/Http/Controllers/[[ clase ]]Controller.php',
                'prueba' => 'tests/Feature/[[ clase ]]Test.php',
                'vistas/index' => 'resources/views/[[ tabla ]]/index.blade.php',
                'vistas/create' => 'resources/views/[[ tabla ]]/create.blade.php',
                'vistas/edit' => 'resources/views/[[ tabla ]]/edit.blade.php',
                'vistas/formulario' => 'resources/views/[[ tabla ]]/_formulario.blade.php',
            ],
            // Líneas que se añaden a archivos existentes, justo encima del comentario «marca».
            // Si el archivo ya contiene la «huella», no se repiten.
            'inserciones' => [
                ['archivo' => 'routes/web.php', 'marca' => '// crud:rutas', 'plantilla' => 'ruta', 'huella' => "->names('[[ tabla ]]')"],
                ['archivo' => 'resources/views/partials/menu.blade.php', 'marca' => '{{-- crud:menu --}}', 'plantilla' => 'menu', 'huella' => "route('[[ tabla ]].index')"],
            ],
        ],

        // API JSON con API Resources, sin vistas
        'api' => [
            'archivos' => [
                'modelo' => 'app/Models/[[ clase ]].php',
                'migracion' => 'database/migrations/[[ fecha ]]_create_[[ tabla ]]_table.php',
                'factory' => 'database/factories/[[ clase ]]Factory.php',
                'request' => 'app/Http/Requests/[[ clase ]]Request.php',
                'recurso' => 'app/Http/Resources/[[ clase ]]Resource.php',
                'controlador' => 'app/Http/Controllers/Api/[[ clase ]]Controller.php',
                'prueba' => 'tests/Feature/Api/[[ clase ]]Test.php',
            ],
            'inserciones' => [
                ['archivo' => 'routes/api.php', 'marca' => '// crud:rutas', 'plantilla' => 'ruta', 'huella' => "->names('api.[[ tabla ]]')"],
            ],
        ],

    ],

];
