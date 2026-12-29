<?php

namespace Tests\Unit\Crud;

use App\Crud\AnalizadorCampos;
use App\Crud\CrudException;
use App\Crud\Nombres;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnalizadorCamposTest extends TestCase
{
    public function test_separa_campos_sin_romper_los_parentesis(): void
    {
        [$nombre, $precio, $estado] = AnalizadorCampos::analizar(
            'nombre:string(120):unique, precio:decimal(10,2):min(0):nullable, estado:enum(borrador,publicado):etiqueta(Situación)'
        );

        $this->assertSame(['120'], $nombre->argumentos);
        $this->assertTrue($nombre->unique);
        $this->assertSame(['10', '2'], $precio->argumentos);
        $this->assertTrue($precio->nullable);
        $this->assertSame('0', $precio->min);
        $this->assertSame(['borrador', 'publicado'], $estado->argumentos);
        $this->assertSame('Situación', $estado->titulo());
    }

    public function test_sin_tipo_es_string(): void
    {
        $this->assertSame('string', AnalizadorCampos::analizar('nombre')[0]->tipo);
    }

    public function test_el_maximo_de_un_decimal_sale_de_su_precision(): void
    {
        [$precio, $cantidad] = AnalizadorCampos::analizar('precio:decimal(6,2), cantidad:decimal(5,0)');

        $this->assertSame('9999.99', $precio->maximo());
        $this->assertSame('99999', $cantidad->maximo());
    }

    #[DataProvider('definicionesNoValidas')]
    public function test_rechaza_definiciones_no_validas(string $definicion): void
    {
        $this->expectException(CrudException::class);

        AnalizadorCampos::analizar($definicion);
    }

    public static function definicionesNoValidas(): array
    {
        return [
            'vacía' => [''],
            'tipo desconocido' => ['nombre:varchar'],
            'nombre con mayúsculas' => ['Nombre:string'],
            'campo reservado' => ['id:integer'],
            'campo repetido' => ['nombre:string, nombre:text'],
            'enum sin opciones' => ['estado:enum'],
            'enum con comillas' => ["estado:enum(a'b)"],
            'modificador desconocido' => ['nombre:string:indice'],
            'min en un texto' => ['nombre:string:min(3)'],
            'mínimo mayor que el máximo' => ['stock:integer:min(10):max(5)'],
            'etiqueta con código' => ["nombre:string:etiqueta(x'; exit)"],
            'todo opcional' => ['nombre:string:nullable, activo:boolean'],
        ];
    }

    #[DataProvider('plurales')]
    public function test_pluraliza_en_espanol(string $clase, string $tabla): void
    {
        $this->assertSame($tabla, (new Nombres($clase))->tabla);
    }

    public static function plurales(): array
    {
        return [['Producto', 'productos'], ['Proveedor', 'proveedores'], ['Lapiz', 'lapices'], ['Crisis', 'crisis'], ['OrdenCompra', 'orden_compras']];
    }

    public function test_la_tabla_y_las_etiquetas_se_pueden_indicar(): void
    {
        $nombres = new Nombres('OrdenCompra', 'ordenes_compra', 'Orden de compra', 'Órdenes de compra');

        $this->assertSame('ordenes_compra', $nombres->tabla);
        $this->assertSame('ordenes-compra', $nombres->ruta());
        $this->assertSame('Órdenes de compra', $nombres->plural);
    }
}
