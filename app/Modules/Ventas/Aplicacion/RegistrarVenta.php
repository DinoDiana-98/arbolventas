<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Lotes\Dominio\EstadoLote;
use App\Modules\Lotes\Dominio\RepositorioDeLotes;
use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use DomainException;
use Illuminate\Support\Str;

final class RegistrarVenta
{
    public function __construct(
        private readonly RepositorioDeLotes $repositorioDeLotes,
        private readonly RepositorioDeVentas $repositorioDeVentas,
    ) {}

    /** @param array<string, mixed> $datos */
    public function ejecutar(string $loteId, array $datos): array
    {
        $lote = $this->repositorioDeLotes->obtenerPorId($loteId)
            ?? throw new DomainException('El lote seleccionado ya no existe.');

        if (! EstadoLote::desdeEtiqueta((string) $lote['estado'])->permiteVenta()) {
            throw new DomainException('El lote ya no está disponible para venta.');
        }

        if ($this->repositorioDeVentas->obtenerPorLote($loteId)) {
            throw new DomainException('El lote ya cuenta con una venta registrada.');
        }

        if (blank($datos['cliente'] ?? null) || blank($datos['documento'] ?? null)) {
            throw new DomainException('El cliente y el documento son obligatorios para registrar una venta.');
        }

        if (! in_array($datos['tipo_pago'] ?? null, ['contado', 'financiado'], true)) {
            throw new DomainException('El tipo de pago no es válido.');
        }

        $codigo = 'VTA-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        $montoInicial = (float) ($datos['monto_inicial'] ?? 0);
        $descuento = (float) ($datos['descuento'] ?? 0);
        $precioBase = (float) ($lote['precioFinal'] ?? 0);

        if ($descuento < 0 || $descuento > 100) {
            throw new DomainException('El descuento debe estar entre 0 y 100 por ciento.');
        }

        $precioFinal = round($precioBase * (1 - ($descuento / 100)), 2);

        if ($montoInicial < 0 || $montoInicial > $precioFinal) {
            throw new DomainException('El monto inicial debe estar entre cero y el precio final del lote.');
        }

        if (($datos['tipo_pago'] ?? null) === 'contado' && $montoInicial !== $precioFinal) {
            throw new DomainException('Una venta al contado debe cancelar el precio final completo.');
        }

        if (($datos['tipo_pago'] ?? null) === 'financiado' && ((int) ($datos['numero_cuotas'] ?? 0) < 1 || empty($datos['cronograma']))) {
            throw new DomainException('Una venta financiada requiere un cronograma de cuotas.');
        }

        $venta = [
            'codigo' => $codigo,
            'lote_id' => $loteId,
            'cliente' => trim((string) ($datos['cliente'] ?? '')),
            'documento' => trim((string) ($datos['documento'] ?? '')),
            'correo' => trim((string) ($datos['correo'] ?? '')),
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'tipo_pago' => (string) ($datos['tipo_pago'] ?? 'financiado'),
            'monto_inicial' => $montoInicial,
            'numero_cuotas' => (int) ($datos['numero_cuotas'] ?? 0),
            'tasa_anual' => (float) ($datos['tasa_anual'] ?? 0),
            'gastos_administrativos' => (float) ($datos['gastos_administrativos'] ?? 0),
            'cronograma' => $datos['cronograma'] ?? [],
            'vendedor' => trim((string) ($datos['vendedor'] ?? '')),
            'vendedor_documento' => trim((string) ($datos['vendedor_documento'] ?? '')),
            'titulares' => $datos['titulares'] ?? [],
            'situacion' => trim((string) ($datos['situacion'] ?? 'Único propietario')),
            'glosa' => trim((string) ($datos['glosa'] ?? '')),
            'fecha_venta' => (string) ($datos['fecha_venta'] ?? now()->toDateString()),
            'tipo_contrato' => (string) ($datos['tipo_contrato'] ?? 'Contrato'),
            'medio_pago' => (string) ($datos['medio_pago'] ?? 'Efectivo'),
            'descuento' => $descuento,
            'precio_base' => $precioBase,
            'precio_venta' => $precioFinal,
            'moneda' => (string) ($datos['moneda'] ?? ($lote['moneda'] ?? 'USD')),
            'tipo_cambio' => (float) ($datos['tipo_cambio'] ?? 0),
            'registrada_en' => now()->toIso8601String(),
        ];

        $lote['estado'] = EstadoLote::Vendido->value;
        $lote['cliente'] = $venta['cliente'];
        $lote['venta_codigo'] = $codigo;

        $this->repositorioDeLotes->guardar($lote);
        $this->repositorioDeVentas->guardar($venta);

        return $venta;
    }
}
