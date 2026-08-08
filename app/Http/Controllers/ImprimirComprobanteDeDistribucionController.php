<?php

namespace App\Http\Controllers;

use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorDistribucion;
use Illuminate\Contracts\View\View;

/**
 * Imprime una constancia simple de la distribución en cualquier estado.
 *
 * Esta es la alternativa del comprobante: no intenta reemplazar el contrato
 * legal de C#. Sirve para Libre, CRM, separaciones, Vendido o Entregado sin
 * inventar una venta cuando todavía no existe una.
 */
final class ImprimirComprobanteDeDistribucionController extends Controller
{
    public function __invoke(
        string $distribucion,
        ObtenerDistribucion $obtenerDistribucion,
        ObtenerVentaPorDistribucion $obtenerVentaPorDistribucion,
    ): View {
        $registro = $obtenerDistribucion->ejecutar($distribucion);
        abort_unless($registro, 404);

        $venta = $obtenerVentaPorDistribucion->ejecutar($distribucion)
            ?? $this->crearComprobanteSinVenta($registro);

        return view('contratos.impresion', [
            'venta' => $venta,
            'distribucion' => $registro,
        ]);
    }

    /** @param array<string, mixed> $distribucion @return array<string, mixed> */
    private function crearComprobanteSinVenta(array $distribucion): array
    {
        // Solo refleja la información disponible; los campos comerciales quedan vacíos hasta que haya una venta.
        return [
            'codigo' => 'CMP-'.(string) ($distribucion['id'] ?? ''),
            'cliente' => (string) ($distribucion['cliente'] ?? ''),
            'documento' => (string) ($distribucion['cliente_documento'] ?? ''),
            'correo' => '',
            'telefono' => '',
            'fecha_venta' => null,
            'registrada_en' => now()->toDateString(),
            'moneda' => (string) ($distribucion['moneda'] ?? ''),
            'precio_venta' => (float) ($distribucion['precioFinal'] ?? 0),
            'tipo_contrato' => 'No aplica',
            'tipo_pago' => 'No aplica',
            'medio_pago' => 'No aplica',
            'monto_inicial' => 0,
            'numero_cuotas' => 0,
            'vendedor' => '',
            'medio_compra' => '',
            'descuento' => 0,
            'glosa' => (string) ($distribucion['glosa'] ?? ''),
        ];
    }
}
