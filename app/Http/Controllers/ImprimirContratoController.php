<?php

namespace App\Http\Controllers;

use App\Modules\Lotes\Aplicacion\ObtenerLote;
use App\Modules\Ventas\Aplicacion\ObtenerVenta;
use Illuminate\Contracts\View\View;

final class ImprimirContratoController extends Controller
{
    public function __invoke(string $venta, ObtenerVenta $obtenerVenta, ObtenerLote $obtenerLote): View
    {
        $operacion = $obtenerVenta->ejecutar($venta);
        abort_unless($operacion, 404);

        $lote = $obtenerLote->ejecutar((string) $operacion['lote_id']);
        abort_unless($lote, 404);

        return view('contratos.impresion', [
            'venta' => $operacion,
            'lote' => $lote,
        ]);
    }
}
