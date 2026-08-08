<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class DistribucionApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Cada prueba inicia desde la plantilla de demostración y no hereda ventas de otra prueba.
        File::deleteDirectory(storage_path('app/demostracion'));
    }

    protected function tearDown(): void
    {
        // Al terminar, elimina únicamente los datos temporales creados durante la prueba.
        File::deleteDirectory(storage_path('app/demostracion'));

        parent::tearDown();
    }

    public function test_lista_las_distribuciones_del_arbol_en_la_version_uno(): void
    {
        // Consulta la ruta versionada como lo hará el árbol o el futuro adaptador de C#.
        $respuesta = $this->getJson('/api/v1/distribuciones?proyecto=altavista&zona=norte&bloque=A&nivel=1');

        // Verifica el contrato básico: respuesta exitosa, versión y datos del primer lote.
        $respuesta
            ->assertOk()
            ->assertJsonPath('meta.version', 'v1')
            ->assertJsonPath('data.0.id', 'AS-N-A1-01')
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'estado',
                    'precio_final',
                    'moneda',
                ]],
                'meta' => ['version', 'total'],
            ]);
    }

    public function test_muestra_el_detalle_de_una_distribucion_existente(): void
    {
        // Pide un lote puntual para alimentar el panel lateral del árbol.
        $respuesta = $this->getJson('/api/v1/distribuciones/AS-N-A1-01');

        // Asegura que el contrato incluya el lote y que una venta inexistente se represente con null.
        $respuesta
            ->assertOk()
            ->assertJsonPath('meta.version', 'v1')
            ->assertJsonPath('data.distribucion.id', 'AS-N-A1-01')
            ->assertJsonPath('data.distribucion.estado', 'Libre')
            ->assertJsonPath('data.venta', null);
    }

    public function test_responde_no_encontrado_para_una_distribucion_inexistente(): void
    {
        // Comprueba que un código incorrecto no reciba una respuesta de éxito vacía.
        $this->getJson('/api/v1/distribuciones/NO-EXISTE')
            ->assertNotFound()
            ->assertJsonPath('message', 'La distribución solicitada no existe.');
    }
}
