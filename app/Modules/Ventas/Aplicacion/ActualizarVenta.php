<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use DomainException;

/**
 * Actualiza condiciones comerciales de una venta ya registrada.
 * El titular se protege para que una edición no cambie quién compró el lote.
 */
final class ActualizarVenta
{
    // Reutiliza los mismos repositorios que el registro para conservar una sola fuente de datos.
    public function __construct(
        private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones,
        private readonly RepositorioDeVentas $repositorioDeVentas,
    ) {}

    /**
     * Guarda los cambios permitidos de una venta existente.
     *
     * @param array<string, mixed> $datos
     */
    public function ejecutar(string $distribucionId, array $datos): array
    {
        $distribucion = $this->repositorioDeDistribuciones->obtenerPorId($distribucionId)
            ?? throw new DomainException('El distribucion seleccionado ya no existe.');
        $ventaExistente = $this->repositorioDeVentas->obtenerPorDistribucion($distribucionId)
            ?? throw new DomainException('No se encontró una venta para actualizar.');

        if (EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']) !== EstadoDistribucion::Vendido) {
            throw new DomainException('Solo se puede editar una venta cuyo distribucion está vendido.');
        }

        if (blank($datos['cliente'] ?? null) || blank($datos['documento'] ?? null)) {
            throw new DomainException('El cliente y el documento son obligatorios para actualizar la venta.');
        }

        // Una venta ya registrada conserva al titular original; solo se editarán sus condiciones comerciales permitidas.
        if (trim((string) $datos['cliente']) !== (string) ($ventaExistente['cliente'] ?? '')
            || trim((string) $datos['documento']) !== (string) ($ventaExistente['documento'] ?? '')
            || ($datos['titulares'] ?? []) !== ($ventaExistente['titulares'] ?? [])) {
            throw new DomainException('No se puede cambiar el titular de una venta registrada.');
        }

        $tipoPago = (string) ($datos['tipo_pago'] ?? '');
        if (! in_array($tipoPago, ['contado', 'financiado'], true)) {
            throw new DomainException('El tipo de pago no es válido.');
        }

        $precioBase = (float) ($distribucion['precioFinal'] ?? 0);
        $descuento = (float) ($datos['descuento'] ?? 0);
        $precioVenta = round($precioBase * (1 - ($descuento / 100)), 2);
        $montoInicial = (float) ($datos['monto_inicial'] ?? 0);

        if ($descuento < 0 || $descuento > 100 || $montoInicial < 0 || $montoInicial > $precioVenta) {
            throw new DomainException('Los importes de la venta no son válidos.');
        }

        if ($tipoPago === 'contado' && $montoInicial !== $precioVenta) {
            throw new DomainException('Una venta al contado debe cancelar el precio final completo.');
        }

        if ($tipoPago === 'financiado' && ((int) ($datos['numero_cuotas'] ?? 0) < 1 || empty($datos['cronograma']))) {
            throw new DomainException('Una venta financiada requiere un cronograma de cuotas.');
        }

        $venta = array_merge($ventaExistente, [
            'cliente' => trim((string) $datos['cliente']),
            'documento' => trim((string) $datos['documento']),
            'correo' => trim((string) ($datos['correo'] ?? '')),
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'tipo_pago' => $tipoPago,
            'medio_pago' => (string) ($datos['medio_pago'] ?? 'Efectivo'),
            'medio_compra' => (string) ($datos['medio_compra'] ?? 'Lead'),
            'monto_inicial' => $montoInicial,
            'numero_cuotas' => $tipoPago === 'financiado' ? (int) $datos['numero_cuotas'] : 0,
            'tasa_anual' => $tipoPago === 'financiado' ? (float) ($datos['tasa_anual'] ?? 0) : 0,
            'gastos_administrativos' => $tipoPago === 'financiado' ? (float) ($datos['gastos_administrativos'] ?? 0) : 0,
            // Mantiene junto a la venta las reglas financieras aplicadas al cronograma guardado.
            'tipo_interes' => $tipoPago === 'financiado' ? (string) ($datos['tipo_interes'] ?? 'TEA') : 'TEA',
            'meses_gracia' => $tipoPago === 'financiado' ? (int) ($datos['meses_gracia'] ?? 0) : 0,
            'cronograma' => $tipoPago === 'financiado' ? ($datos['cronograma'] ?? []) : [],
            'vendedor' => trim((string) ($datos['vendedor'] ?? '')),
            'vendedor_documento' => trim((string) ($datos['vendedor_documento'] ?? '')),
            'titulares' => $datos['titulares'] ?? [],
            'situacion' => (string) ($datos['situacion'] ?? 'Único propietario'),
            'glosa' => trim((string) ($datos['glosa'] ?? '')),
            'fecha_venta' => (string) ($datos['fecha_venta'] ?? now()->toDateString()),
            'tipo_contrato' => 'Contrato',
            'descuento' => $descuento,
            'precio_base' => $precioBase,
            'precio_venta' => $precioVenta,
            'moneda' => (string) ($datos['moneda'] ?? ($distribucion['moneda'] ?? 'USD')),
            'tipo_cambio' => (float) ($datos['tipo_cambio'] ?? 0),
            'actualizada_en' => now()->toIso8601String(),
        ]);

        $distribucion['cliente'] = $venta['cliente'];
        $distribucion['cliente_documento'] = $venta['documento'];
        $this->repositorioDeDistribuciones->guardar($distribucion);
        $this->repositorioDeVentas->guardar($venta);

        return $venta;
    }
}
