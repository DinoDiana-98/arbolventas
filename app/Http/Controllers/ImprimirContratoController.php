<?php

namespace App\Http\Controllers;

use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Contratos\Aplicacion\ConstruirDatosDeContrato;
use App\Modules\Ventas\Aplicacion\ObtenerVenta;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ImprimirContratoController extends Controller
{
    /**
     * Imprime el contrato, no el comprobante.
     *
     * En FrmFichaRegistro.cs, Imprimir() llamaba a ImprimirContatoVentaCONTADO()
     * o ImprimirContatoVentaCREDITO() cuando la ficha estaba vendida. Conservamos
     * esa regla: una distribución libre, separada o CRM no puede imprimir contrato.
     */
    public function __invoke(
        string $venta,
        Request $request,
        ObtenerVenta $obtenerVenta,
        ObtenerDistribucion $obtenerDistribucion,
        ConstruirDatosDeContrato $construirDatosDeContrato,
    ): View
    {
        $operacion = $obtenerVenta->ejecutar($venta);
        abort_unless($operacion, 404);

        $distribucion = $obtenerDistribucion->ejecutar((string) $operacion['distribucion_id']);
        abort_unless($distribucion, 404);

        abort_unless(in_array($distribucion['estado'] ?? null, ['Vendido', 'Entregado'], true), 403);

        // C# emitía un original y luego una copia. ?copia=1 permite ensayar esa salida sin duplicar datos.
        $datosContrato = $construirDatosDeContrato->ejecutar(
            $operacion,
            $distribucion,
            $request->boolean('copia'),
        );

        return view('contratos.venta', compact('datosContrato'));
    }
}
