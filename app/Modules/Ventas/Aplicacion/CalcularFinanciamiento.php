<?php

namespace App\Modules\Ventas\Aplicacion;

use DateTimeImmutable;

final class CalcularFinanciamiento
{
    /** @return list<array{numero: int, fecha: string, amortizacion: float, intereses: float, cuota: float, saldo: float}> */
    public function ejecutar(float $monto, int $cuotas, float $tasaAnual, float $gastos = 0): array
    {
        $cuotas = max(1, min($cuotas, 360));
        $monto = max(0, $monto);
        $tasaMensual = $tasaAnual > 0 ? pow(1 + ($tasaAnual / 100), 1 / 12) - 1 : 0;
        $cuotaBase = $tasaMensual > 0
            ? $monto * ($tasaMensual * pow(1 + $tasaMensual, $cuotas)) / (pow(1 + $tasaMensual, $cuotas) - 1)
            : $monto / $cuotas;

        $saldo = $monto;
        $fecha = new DateTimeImmutable('first day of next month');
        $resultado = [];

        for ($numero = 1; $numero <= $cuotas; $numero++) {
            $intereses = $saldo * $tasaMensual;
            $amortizacion = $numero === $cuotas ? $saldo : max(0, $cuotaBase - $intereses);
            $importe = $amortizacion + $intereses + ($numero === 1 ? $gastos : 0);
            $saldo = max(0, $saldo - $amortizacion);

            $resultado[] = [
                'numero' => $numero,
                'fecha' => $fecha->modify('+'.($numero - 1).' months')->format('Y-m-d'),
                'amortizacion' => round($amortizacion, 2),
                'intereses' => round($intereses, 2),
                'cuota' => round($importe, 2),
                'saldo' => round($saldo, 2),
            ];
        }

        return $resultado;
    }
}
