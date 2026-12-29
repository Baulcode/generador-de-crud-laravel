<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Datos de ejemplo de los dos módulos generados. */
    public function run(): void
    {
        $catalogo = [
            'Audio' => [['Audífonos inalámbricos', 'AUD-001', 189.90, 24, 'publicado'], ['Parlante portátil', 'AUD-002', 129.00, 0, 'agotado'], ['Micrófono de mesa', 'AUD-003', 210.50, 12, 'publicado']],
            'Computación' => [['Teclado mecánico', 'COM-001', 249.00, 18, 'publicado'], ['Mouse ergonómico', 'COM-002', 95.50, 40, 'publicado'], ['Monitor 27 pulgadas', 'COM-003', 899.00, 7, 'borrador']],
            'Oficina' => [['Silla de escritorio', 'OFI-001', 549.90, 5, 'publicado'], ['Lámpara LED', 'OFI-002', 79.90, 33, 'borrador']],
        ];

        foreach ($catalogo as $nombre => $productos) {
            $categoria = Categoria::create(['nombre' => $nombre, 'descripcion' => "Productos de {$nombre}.", 'activa' => true]);

            foreach ($productos as $i => [$producto, $sku, $precio, $stock, $estado]) {
                Producto::create([
                    'nombre' => $producto,
                    'sku' => $sku,
                    'categoria_id' => $categoria->id,
                    'precio' => $precio,
                    'stock' => $stock,
                    'estado' => $estado,
                    'disponible_desde' => now()->subDays(10 * ($i + 1)),
                ]);
            }
        }
    }
}
