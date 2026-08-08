<?php

namespace Tests\Feature\Api\V1;

use Tests\TestCase;

final class FinanciamientoApiTest extends TestCase
{
    public function test_simula_el_cronograma_financiero_sin_escribir_datos(): void
    {
        // Envía los mismos parámetros que usará luego la pantalla de venta o el adaptador de C#.
        $respuesta = $this->postJson('/api/v1/financiamientos/simular', [
            'capital' => 1000,
            'numero_cuotas' => 3,
            'tea' => 0,
            'gastos_administrativos' => 10,
            'fecha_primera_cuota' => '2026-01-31',
        ]);

        // Confirma que la versión y el ajuste final respeten el contrato de la API.
        $respuesta
            ->assertOk()
            ->assertJsonPath('meta.version', 'v1')
            ->assertJsonPath('data.tem', 0)
            ->assertJsonPath('data.cronograma.0.cuota', 343.34)
            ->assertJsonPath('data.cronograma.2.saldo', 0);
    }
}
