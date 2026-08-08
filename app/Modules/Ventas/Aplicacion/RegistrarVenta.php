<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use DomainException;

/**
 * Coordina el registro de una venta nueva.
 * Aquí viven las validaciones comerciales que no dependen todavía del módulo de pagos.
 */
final class RegistrarVenta
{
    // Los repositorios permiten usar JSON hoy y reemplazarlo por base de datos después.
    public function __construct(
        private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones,
        private readonly RepositorioDeVentas $repositorioDeVentas,
    ) {}

    /**
     * Revisa los datos recibidos, guarda la venta y actualiza el estado del lote como vendido.
     *
     * @param array<string, mixed> $datos
     */
    public function ejecutar(string $distribucionId, array $datos): array
    {
        $distribucion = $this->repositorioDeDistribuciones->obtenerPorId($distribucionId)
            ?? throw new DomainException('El distribucion seleccionado ya no existe.');

        $estadoActual = EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']);

        $esSeparacionCliente = $estadoActual === EstadoDistribucion::SeparadoCliente;

        if (! $estadoActual->permiteVenta()) {
            throw new DomainException('El estado actual de la distribución no permite registrar una venta.');
        }

        if (! EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->puedeCambiarA(EstadoDistribucion::Vendido)) {
            throw new DomainException('El distribucion ya no está disponible para venta.');
        }

        // Un distribucion solo puede tener una venta vigente; evita duplicados al reintentar el registro.
        if ($this->repositorioDeVentas->obtenerPorDistribucion($distribucionId)) {
            throw new DomainException('El distribucion ya cuenta con una venta registrada.');
        }

        if (blank($datos['cliente'] ?? null) || blank($datos['documento'] ?? null)) {
            throw new DomainException('El cliente y el documento son obligatorios para registrar una venta.');
        }

        if (! in_array($datos['tipo_pago'] ?? null, ['contado', 'financiado'], true)) {
            throw new DomainException('El tipo de pago no es válido.');
        }

        if ($esSeparacionCliente && (($datos['tipo_pago'] ?? null) !== 'contado' || ($datos['medio_pago'] ?? null) !== 'Total acumulado')) {
            throw new DomainException('Una venta desde Separado Cliente debe registrarse al contado con tipo de pago Total acumulado.');
        }

        $codigo = 'VTA-'.now()->format('Ymd-His');
        $montoInicial = (float) ($datos['monto_inicial'] ?? 0);
        $descuento = (float) ($datos['descuento'] ?? 0);
        $precioBase = (float) ($distribucion['precioFinal'] ?? 0);

        if ($descuento < 0 || $descuento > 100) {
            throw new DomainException('El descuento debe estar entre 0 y 100 por ciento.');
        }

        // El descuento se aplica sobre el precio del distribucion antes de validar la cuota inicial.
        $precioFinal = round($precioBase * (1 - ($descuento / 100)), 2);

        if ($montoInicial < 0 || $montoInicial > $precioFinal) {
            throw new DomainException('El monto inicial debe estar entre cero y el precio final del distribucion.');
        }

        if (($datos['tipo_pago'] ?? null) === 'contado' && $montoInicial !== $precioFinal) {
            throw new DomainException('Una venta al contado debe cancelar el precio final completo.');
        }

        if (($datos['tipo_pago'] ?? null) === 'financiado' && ((int) ($datos['numero_cuotas'] ?? 0) < 1 || empty($datos['cronograma']))) {
            throw new DomainException('Una venta financiada requiere un cronograma de cuotas.');
        }

        $venta = [
            'codigo' => $codigo,
            'distribucion_id' => $distribucionId,
            'cliente' => trim((string) ($datos['cliente'] ?? '')),
            'documento' => trim((string) ($datos['documento'] ?? '')),
            'correo' => trim((string) ($datos['correo'] ?? '')),
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'tipo_pago' => (string) ($datos['tipo_pago'] ?? 'financiado'),
            'monto_inicial' => $montoInicial,
            'numero_cuotas' => (int) ($datos['numero_cuotas'] ?? 0),
            'tasa_anual' => (float) ($datos['tasa_anual'] ?? 0),
            'gastos_administrativos' => (float) ($datos['gastos_administrativos'] ?? 0),
            // Se guarda la configuración usada para que una futura edición no dependa de parámetros actuales distintos.
            'tipo_interes' => (string) ($datos['tipo_interes'] ?? 'TEA'),
            'meses_gracia' => (int) ($datos['meses_gracia'] ?? 0),
            'cronograma' => $datos['cronograma'] ?? [],
            'vendedor' => trim((string) ($datos['vendedor'] ?? '')),
            'vendedor_documento' => trim((string) ($datos['vendedor_documento'] ?? '')),
            'titulares' => $datos['titulares'] ?? [],
            'situacion' => trim((string) ($datos['situacion'] ?? 'Único propietario')),
            'glosa' => trim((string) ($datos['glosa'] ?? '')),
            'fecha_venta' => (string) ($datos['fecha_venta'] ?? now()->toDateString()),
            'tipo_contrato' => 'Contrato',
            'medio_pago' => (string) ($datos['medio_pago'] ?? 'Efectivo'),
            'medio_compra' => (string) ($datos['medio_compra'] ?? 'Lead'),
            'descuento' => $descuento,
            'precio_base' => $precioBase,
            'precio_venta' => $precioFinal,
            'moneda' => (string) ($datos['moneda'] ?? ($distribucion['moneda'] ?? 'USD')),
            'tipo_cambio' => (float) ($datos['tipo_cambio'] ?? 0),
            'registrada_en' => now()->toIso8601String(),
        ];

        // La venta y el distribucion quedan enlazados para que el árbol refleje al nuevo propietario.
        $distribucion['estado'] = EstadoDistribucion::Vendido->value;
        $distribucion['cliente'] = $venta['cliente'];
        $distribucion['cliente_documento'] = $venta['documento'];
        $distribucion['venta_codigo'] = $codigo;
        // La glosa del distribucion deja un resumen inmediato de la venta para el Árbol de Ventas.
        $distribucion['glosa'] = $this->construirGlosaDeVenta($distribucion, $venta);

        $this->repositorioDeDistribuciones->guardar($distribucion);
        $this->repositorioDeVentas->guardar($venta);

        return $venta;
    }

    /**
     * Arma un texto corto que el árbol muestra como explicación de la venta.
     *
     * @param array<string, mixed> $distribucion
     * @param array<string, mixed> $venta
     */
    private function construirGlosaDeVenta(array $distribucion, array $venta): string
    {
        // Los titulares se muestran en una sola línea para que la glosa siga siendo fácil de leer.
        $titulares = array_filter(array_map(
            static fn (mixed $titular): string => trim(sprintf(
                '%s%s',
                (string) ($titular['nombre'] ?? ''),
                filled($titular['documento'] ?? null) ? ' ('.trim((string) $titular['documento']).')' : '',
            )),
            is_array($venta['titulares'] ?? null) ? $venta['titulares'] : [],
        ));

        $detalles = [
            "Venta {$venta['codigo']}",
            "Cliente: {$venta['cliente']} ({$venta['documento']})",
            "Fecha: {$venta['fecha_venta']}",
            "Contrato: {$venta['tipo_contrato']}",
            'Pago: '.ucfirst((string) $venta['tipo_pago'])." · {$venta['medio_pago']}",
            "Medio de compra: {$venta['medio_compra']}",
            'Importe: '.trim((string) $venta['moneda']).' '.number_format((float) $venta['precio_venta'], 2),
        ];

        if (filled($venta['vendedor'] ?? null)) {
            $detalles[] = "Vendedor: {$venta['vendedor']}";
        }

        if ($titulares !== []) {
            $detalles[] = 'Titulares: '.implode(', ', $titulares);
        }

        // Se conserva la glosa anterior, por ejemplo el motivo de una separación previa.
        $observaciones = array_unique(array_filter([
            trim((string) ($distribucion['glosa'] ?? '')),
            trim((string) ($venta['glosa'] ?? '')),
        ]));

        if ($observaciones !== []) {
            $detalles[] = 'Observaciones: '.implode(' | ', $observaciones);
        }

        return implode(' · ', $detalles);
    }
}
