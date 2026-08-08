<?php

namespace Tests\Unit\Ventas;

use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use PHPUnit\Framework\TestCase;

final class CalcularFinanciamientoCSharpTest extends TestCase
{
    public function test_reproduce_la_tem_y_las_cuotas_tea_del_algoritmo_csharp(): void
    {
        $calculadora = new CalcularFinanciamiento();

        // Valores calculados con la fórmula de CalcularTem y CalcularCuota del escritorio C#.
        $cronograma = $calculadora->ejecutar(10000, 3, 12, 10, 'TEA', 0, '2026-01-31');

        $this->assertSame(0.94888, $calculadora->calcularTem(12));
        $this->assertSame([
            ['numero' => 1, 'fecha' => '2026-01-31', 'amortizacion' => 3301.91, 'intereses' => 94.89, 'cuota' => 3406.8, 'saldo' => 6698.09],
            ['numero' => 2, 'fecha' => '2026-02-28', 'amortizacion' => 3333.24, 'intereses' => 63.56, 'cuota' => 3406.8, 'saldo' => 3364.85],
            ['numero' => 3, 'fecha' => '2026-03-31', 'amortizacion' => 3364.85, 'intereses' => 31.93, 'cuota' => 3396.78, 'saldo' => 0.0],
        ], $cronograma);
    }

    public function test_aplica_el_redondeo_y_el_ajuste_final_de_csharp_sin_interes(): void
    {
        $calculadora = new CalcularFinanciamiento();

        // C# redondea hacia arriba la cuota regular y absorbe el saldo en la última cuota.
        $cronograma = $calculadora->ejecutar(1000, 3, 0, 10, 'TEA', 0, '2026-01-31');

        $this->assertSame(343.34, $cronograma[0]['cuota']);
        $this->assertSame(333.34, $cronograma[0]['amortizacion']);
        $this->assertSame(333.32, $cronograma[2]['cuota']);
        $this->assertSame(0.0, $cronograma[2]['saldo']);
    }

    public function test_recalcula_la_cuota_despues_de_los_meses_de_gracia(): void
    {
        $calculadora = new CalcularFinanciamiento();

        // En la gracia no cobra interés y, al terminar, vuelve a calcular sobre el saldo restante.
        $cronograma = $calculadora->ejecutar(1200, 4, 12, 0, 'TEA', 1, '2026-01-31');

        $this->assertSame(0.0, $cronograma[0]['intereses']);
        $this->assertSame(300.0, $cronograma[0]['amortizacion']);
        $this->assertGreaterThan(0.0, $cronograma[1]['intereses']);
        $this->assertSame(0.0, $cronograma[3]['saldo']);
    }
}
