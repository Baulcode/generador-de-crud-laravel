# Generador de CRUD en Laravel con tu estilo

Comando Artisan para Laravel 13 que crea **modelo, migración, factory, Form Request, controlador,
vistas y pruebas** a partir de una lista de campos. El código sale de **tus propias plantillas**, así
que cada módulo nuevo queda escrito como lo harías tú.

```bash
php artisan crear:crud Proveedor --campos="nombre:string(120), correo:email:unique, activo:boolean" --migrar
```

## Características

- Diez tipos de campo, con relaciones `belongsTo` y listas de opciones.
- Dos estilos: `web` (Blade + Bootstrap 5) y `api` (API Resources). Puedes añadir los tuyos.
- Plantillas editables en `stubs/crud` y lista de archivos configurable en `config/crud.php`.
- Plurales en español (`Proveedor` → `proveedores`) y parámetros de ruta correctos.
- `--simular` para ver los cambios sin escribir nada; los archivos existentes no se pisan sin `--forzar`.
- Comprueba la sintaxis del PHP antes de escribir: una plantilla rota no deja el proyecto a medias.
- Cada módulo incluye sus pruebas. El proyecto trae 48 en total.
- Dos módulos de ejemplo creados con el comando: categorías y productos.

## Capturas

![Salida del comando crear:crud en modo simulación](docs/comando-crear-crud-laravel.png)

![Listado de productos generado](docs/listado-crud-generado-laravel.png)

![Formulario de edición generado](docs/formulario-crud-generado-laravel.png)

## Requisitos

- PHP 8.3 o superior con las extensiones `pdo_sqlite` y `mbstring`
- Composer
- SQLite (o MySQL/MariaDB/PostgreSQL, cambiando `DB_CONNECTION` en `.env`)

## Instalación

```bash
git clone https://github.com/Baulcode/generador-de-crud-laravel.git
cd generador-de-crud-laravel
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Abre http://127.0.0.1:8000. No hace falta usuario: el ejemplo no tiene inicio de sesión.

> Los módulos generados no llevan autenticación. Añade el middleware `auth` y tus políticas antes de
> usarlos en producción.

### Llevarlo a tu proyecto

1. Copia `app/Crud`, `app/Console/Commands/CrearCrud.php`, `config/crud.php` y `stubs/crud`.
2. Registra `GeneradorCrud` como en `app/Providers/AppServiceProvider.php`.
3. Escribe el comentario `// crud:rutas` en `routes/web.php` (y en `routes/api.php` si usas el estilo `api`).
4. Escribe `{{-- crud:menu --}}` en `resources/views/partials/menu.blade.php`, o quita esa inserción de `config/crud.php`.
5. Las vistas extienden `layouts.app` y muestran los avisos `ok` y `error` de la sesión.

## Uso

Cada campo es `nombre:tipo:modificadores`, separados por comas. Sin tipo, es `string`.

| Tipo | Ejemplo |
|---|---|
| `string` | `nombre:string(120)` |
| `email` | `correo:email:unique` |
| `text` | `notas:text:nullable` |
| `integer` | `stock:integer:min(0)` |
| `decimal` | `precio:decimal(10,2):min(0)` |
| `boolean` | `activo:boolean` |
| `date`, `datetime` | `entrega:date` |
| `enum` | `estado:enum(borrador,publicado)` |
| `belongsTo` | `categoria:belongsTo`, `autor:belongsTo(User)` |

Modificadores: `nullable`, `unique`, `min(n)`, `max(n)` y `etiqueta(Texto visible)`.

| Opción | Qué hace |
|---|---|
| `--estilo=api` | Usa otro juego de plantillas |
| `--tabla=ordenes_compra` | Indica la tabla si el plural automático no es correcto |
| `--singular=` / `--plural=` | Textos visibles, con acentos |
| `--simular` | Muestra lo que haría |
| `--forzar` | Reemplaza los archivos existentes |
| `--migrar` | Ejecuta las migraciones al terminar |

### Cambiar el estilo

Edita los archivos de `stubs/crud/web`. Los marcadores son `[[ clase ]]`, `[[ variable ]]`,
`[[ tabla ]]`, `[[ ruta ]]`, `[[ singular ]]`, `[[ plural ]]`, `[[ columnas ]]`, `[[ rellenables ]]`,
`[[ casts ]]`, `[[ reglas ]]`, `[[ factory ]]`, `[[ relaciones ]]`, `[[ controles ]]`… La lista completa
está en `GeneradorCrud::marcas()`.

Para generar un archivo más, crea su plantilla y añádela en `config/crud.php`:

```php
'policy' => 'app/Policies/[[ clase ]]Policy.php',   // stubs/crud/web/policy.stub
```

### Pruebas

```bash
php artisan test
```

## Artículos relacionados

| Artículos | Artículos |
|---|---|
| [Validación de formularios clase Request: Laravel 5](https://www.baulphp.com/blog/validacion-de-formularios-clase-request-laravel-5/) | [API REST ligera con Laravel 12 paso a paso](https://www.baulphp.com/blog/api-rest-laravel-12/) |
| [Cómo mejorar tu código Laravel como un senior (Guía completa 2026)](https://www.baulphp.com/blog/mejorar-codigo-laravel-como-un-senior/) | [Laravel: cómo crear paquetes PHP reutilizables y publicarlos en Packagist](https://www.baulphp.com/blog/crear-paquetes-laravel-publicar-packagist/) |
| [Laravel Modular: cómo dividir una aplicación en módulos independientes](https://www.baulphp.com/blog/laravel-modular-dividir-aplicacion-en-modulos/) | [Laravel: cómo prevenir SQL Injection y Mass Assignment paso a paso](https://www.baulphp.com/blog/prevenir-sql-injection-mass-assignment-laravel/) |
| [Cómo proteger una API REST en Laravel: seguridad, permisos y validaciones](https://www.baulphp.com/blog/proteger-api-rest-laravel/) | [Cómo normalizar una base de datos en Laravel: ejemplo práctico con MySQL, migraciones y relaciones](https://www.baulphp.com/blog/normalizar-base-de-datos-laravel/) |
| [7 errores comunes al programar en Laravel (y cómo evitarlos)](https://www.baulphp.com/blog/errores-comunes-programar-laravel/) | [Problema N+1 en Laravel: Qué es y Cómo Solucionarlo con Eager Loading](https://www.baulphp.com/blog/problema-n-plus-1-laravel-eager-loading/) |
| [Importar y exportar Excel en Laravel con Laravel Excel (Maatwebsite)](https://www.baulphp.com/download/laravel-excel-importar-exportar/) | [Descargar CRUD PHP PDO BootStrap Modal](https://www.baulphp.com/download/descargar-crud-php-pdo-bootstrap-modal/) |

## Licencia

Proyecto de código abierto bajo la licencia [MIT](https://opensource.org/licenses/MIT).
