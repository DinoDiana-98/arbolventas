<?php

namespace App\Modules\Ventas\Aplicacion;

use DateTimeImmutable;
use DomainException;

/**
 * Calcula cronogramas usando las mismas reglas visibles en FrmFichaRegistro de C#.
 *
 * El capital recibido ya debe descontar iniciales y bonos. Así el cálculo no depende
 * de JSON ni de la futura base de datos: ambas fuentes solo proporcionan parámetros.
 */
final class CalcularFinanciamiento
{
    private const TIPO_INTERES_TEA = 'TEA';

    /**
     * @return list<array{numero: int, fecha: string, amortizacion: float, intereses: float, cuota: float, saldo: float}>
     */
    public function ejecutar(
        float $capital,
        int $numeroCuotas,
        float $tasaAnual,
        float $gastosAdministrativos = 0,
        string $tipoInteres = self::TIPO_INTERES_TEA,
        int $mesesDeGracia = 0,
        ?string $fechaPrimeraCuota = null,
        ?float $baseInteresSimple = null,
    ): array {
        // Evita convertir silenciosamente un error de negocio en un cronograma inválido.
        if ($capital < 0 || $numeroCuotas < 1 || $numeroCuotas > 360 || $tasaAnual < 0 || $gastosAdministrativos < 0) {
            throw new DomainException('Los datos financieros no son válidos para generar las cuotas.');
        }

        // C# permite meses de gracia dentro del número total de cuotas, no cuotas adicionales.
        if ($mesesDeGracia < 0 || $mesesDeGracia >= $numeroCuotas) {
            throw new DomainException('Los meses de gracia deben ser menores que el número de cuotas.');
        }

        // C# calcula TEM desde TEA y la redondea a cinco decimales antes de usarla.
        $tasaMensual = $this->calcularTem($tasaAnual);
        $tipoInteres = strtoupper(trim($tipoInteres));
        $fechaInicial = $this->resolverFechaPrimeraCuota($fechaPrimeraCuota);
        $saldo = round($capital, 2);
        $baseInteresSimple ??= $capital;

        // Esta es la misma cuota inicial que C#: francesa para TEA y cuota lineal para otro tipo.
        $cuotaFija = $this->calcularCuotaCSharp(
            $saldo,
            $numeroCuotas,
            $gastosAdministrativos,
            $tasaAnual,
            $tasaMensual,
            $tipoInteres,
            $mesesDeGracia,
        );
        $cronograma = [];

        for ($numero = 1; $numero <= $numeroCuotas; $numero++) {
            $esPeriodoDeGracia = $numero <= $mesesDeGracia;

            // Al acabar la gracia, C# vuelve a calcular la cuota para el saldo y plazo restantes.
            if ($numero === $mesesDeGracia + 1 && $mesesDeGracia > 0) {
                $cuotaFija = $this->calcularCuotaCSharp(
                    $saldo,
                    $numeroCuotas - $mesesDeGracia,
                    $gastosAdministrativos,
                    $tasaAnual,
                    $tasaMensual,
                    $tipoInteres,
                    0,
                );
            }

            // Durante la gracia C# deja el interés en cero; después calcula TEA o interés simple.
            $intereses = $esPeriodoDeGracia
                ? 0.0
                : $this->calcularInteresDelPeriodo($saldo, $baseInteresSimple, $tasaAnual, $tasaMensual, $tipoInteres);

            if ($numero === $numeroCuotas) {
                // La última cuota absorbe el saldo: el escritorio no vuelve a sumar el gasto administrativo aquí.
                $amortizacion = $saldo;
                $cuota = round($intereses + $amortizacion, 2);
            } else {
                $cuota = $cuotaFija;
                $amortizacion = round(($cuota - $gastosAdministrativos) - $intereses, 2);
            }

            // La amortización jamás debe volver negativo el saldo de la operación.
            if ($amortizacion < 0 || $amortizacion > $saldo) {
                throw new DomainException('La cuota calculada no amortiza un monto válido del saldo.');
            }

            $saldo = round($saldo - $amortizacion, 2);
            $cronograma[] = [
                'numero' => $numero,
                // En una venta nueva C# suma cada período desde la primera fecha elegida, no desde la cuota anterior.
                'fecha' => $this->sumarMesesComoCSharp($fechaInicial, $numero - 1)->format('Y-m-d'),
                'amortizacion' => $amortizacion,
                'intereses' => $intereses,
                'cuota' => $cuota,
                'saldo' => $saldo,
            ];

        }

        return $cronograma;
    }

    /**
     * Recalcula una edición manual de cuotas. La interfaz podrá ofrecer después “solo esta fecha”
     * o “esta y las siguientes”; aquí solo se valida y recalcula el resultado que llegue.
     *
     * @param list<array{fecha: string, cuota: float|int|string}> $cuotasEditadas
     * @return list<array{numero: int, fecha: string, amortizacion: float, intereses: float, cuota: float, saldo: float}>
     */
    public function recalcularDesdeCuotasEditadas(float $capital, float $tasaAnual, float $gastosAdministrativos, array $cuotasEditadas): array
    {
        if ($cuotasEditadas === [] || $capital < 0 || $tasaAnual < 0 || $gastosAdministrativos < 0) {
            throw new DomainException('Genera un cronograma financiero válido antes de recalcularlo.');
        }

        $saldo = round($capital, 2);
        $tasaMensual = $this->calcularTem($tasaAnual);
        $ultimaCuota = count($cuotasEditadas);
        $fechaAnterior = null;
        $resultado = [];

        foreach ($cuotasEditadas as $indice => $cuotaEditada) {
            $numero = $indice + 1;
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($cuotaEditada['fecha'] ?? ''));

            // Protege el cronograma contra fechas inválidas o colocadas fuera de orden.
            if (! $fecha || $fecha->format('Y-m-d') !== ($cuotaEditada['fecha'] ?? '') || ($fechaAnterior && $fecha < $fechaAnterior)) {
                throw new DomainException("La fecha de la cuota {$numero} no es válida o está fuera de orden.");
            }

            $intereses = $tasaAnual > 0 ? round($saldo * ($tasaMensual / 100), 2) : 0.0;
            // El C# incorpora el gasto en todas las cuotas calculadas, excepto en el ajuste final.
            $gastoEnCuota = $numero === $ultimaCuota ? 0.0 : $gastosAdministrativos;

            if ($numero === $ultimaCuota) {
                $amortizacion = $saldo;
                $importe = round($amortizacion + $intereses, 2);
            } else {
                $importe = round((float) ($cuotaEditada['cuota'] ?? 0), 2);
                $amortizacion = round($importe - $intereses - $gastoEnCuota, 2);

                if ($amortizacion <= 0 || $amortizacion >= $saldo) {
                    throw new DomainException("La cuota {$numero} no deja un saldo válido para las siguientes cuotas.");
                }
            }

            $saldo = round($saldo - $amortizacion, 2);
            $resultado[] = [
                'numero' => $numero,
                'fecha' => $fecha->format('Y-m-d'),
                'amortizacion' => $amortizacion,
                'intereses' => $intereses,
                'cuota' => $importe,
                'saldo' => $saldo,
            ];
            $fechaAnterior = $fecha;
        }

        return $resultado;
    }

    /**
     * Equivale a CalcularTem de C#: la TEM queda expresada como porcentaje y con cinco decimales.
     */
    public function calcularTem(float $tasaAnual): float
    {
        return round((pow(1 + ($tasaAnual / 100), 1 / 12) - 1) * 100, 5);
    }

    private function calcularCuotaCSharp(float $saldo, int $numeroCuotas, float $gastos, float $tea, float $tem, string $tipoInteres, int $mesesDeGracia): float
    {
        $interesMensual = $tem / 100;

        if ($tem !== 0.0 && $tea !== 0.0 && $mesesDeGracia <= 0) {
            if ($tipoInteres === self::TIPO_INTERES_TEA) {
                $potencia = pow(1 + $interesMensual, $numeroCuotas);
                $cuota = $saldo * (($potencia * $interesMensual) / ($potencia - 1));
            } else {
                $cuota = ($saldo / $numeroCuotas) + ($saldo * ($tea / 100) / 12);
            }
        } else {
            $cuota = $saldo / $numeroCuotas;
        }

        // Math.Ceiling(valor * 100) / 100: redondeo a favor de la inmobiliaria.
        return ceil(($cuota + $gastos) * 100) / 100;
    }

    private function calcularInteresDelPeriodo(float $saldo, float $baseInteresSimple, float $tea, float $tem, string $tipoInteres): float
    {
        if ($tea === 0.0) {
            return 0.0;
        }

        if ($tipoInteres === self::TIPO_INTERES_TEA) {
            return round($saldo * ($tem / 100), 2);
        }

        // En el tipo no-TEA C# toma la base comercial inicial, no el saldo decreciente.
        return round(($baseInteresSimple * ($tea / 100)) / 12, 2);
    }

    private function resolverFechaPrimeraCuota(?string $fecha): DateTimeImmutable
    {
        if ($fecha === null) {
            // Mantiene el comportamiento actual de la pantalla hasta que se conecte la fecha configurada del proyecto.
            return new DateTimeImmutable('first day of next month');
        }

        $fechaConvertida = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

        if (! $fechaConvertida || $fechaConvertida->format('Y-m-d') !== $fecha) {
            throw new DomainException('La fecha de la primera cuota no es válida.');
        }

        return $fechaConvertida;
    }

    private function sumarMesesComoCSharp(DateTimeImmutable $fecha, int $meses): DateTimeImmutable
    {
        $indiceMes = ((int) $fecha->format('n') - 1) + $meses;
        $anio = (int) $fecha->format('Y') + intdiv($indiceMes, 12);
        $mes = ($indiceMes % 12) + 1;
        $dia = min((int) $fecha->format('j'), cal_days_in_month(CAL_GREGORIAN, $mes, $anio));

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
    }
}
