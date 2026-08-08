<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Distribuciones\Aplicacion\BuscarDistribuciones;
use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorDistribucion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Punto de entrada HTTP de la versión 1 para consultar el árbol de ventas.
 *
 * Este controlador no decide reglas comerciales ni conoce si los datos son JSON o base de
 * datos: delega ambas cosas a los casos de uso ya existentes. Cuando se conecte MySQL,
 * cambiará el repositorio interno y estas rutas conservarán el mismo contrato.
 */
final class DistribucionController extends Controller
{
    // Laravel entrega automáticamente estas tres herramientas cuando llega una solicitud al API.
    public function __construct(
        private readonly BuscarDistribuciones $buscarDistribuciones,
        private readonly ObtenerDistribucion $obtenerDistribucion,
        private readonly ObtenerVentaPorDistribucion $obtenerVentaPorDistribucion,
    ) {}

    /**
     * Lista las distribuciones del árbol, con filtros opcionales de ubicación o búsqueda.
     */
    public function index(Request $request): JsonResponse
    {
        // Valida únicamente los filtros de lectura que la pantalla puede enviar.
        $filtros = $request->validate([
            'proyecto' => ['nullable', 'string', 'max:100'],
            'zona' => ['nullable', 'string', 'max:100'],
            'bloque' => ['nullable', 'string', 'max:100'],
            'nivel' => ['nullable', 'string', 'max:100'],
            'busqueda' => ['nullable', 'string', 'max:150'],
        ]);

        // Reutiliza la búsqueda del módulo; la API no duplica esa lógica.
        $distribuciones = $this->buscarDistribuciones->ejecutar($filtros);

        // Devuelve un resumen estable para que futuros cambios internos no rompan al árbol.
        return response()->json([
            'data' => array_map($this->resumirDistribucion(...), $distribuciones),
            'meta' => [
                'version' => 'v1',
                'total' => count($distribuciones),
            ],
        ]);
    }

    /**
     * Muestra una distribución seleccionada y la venta relacionada, si la hubiera.
     */
    public function show(string $distribucion): JsonResponse
    {
        // Busca primero el lote/distribución para responder 404 cuando el código no existe.
        $detalle = $this->obtenerDistribucion->ejecutar($distribucion);

        if ($detalle === null) {
            return response()->json([
                'message' => 'La distribución solicitada no existe.',
            ], 404);
        }

        // La venta se consulta aparte porque una distribución libre o separada aún no la tiene.
        $venta = $this->obtenerVentaPorDistribucion->ejecutar($distribucion);

        return response()->json([
            'data' => [
                'distribucion' => $this->detallarDistribucion($detalle),
                'venta' => $venta === null ? null : $this->resumirVenta($venta),
            ],
            'meta' => ['version' => 'v1'],
        ]);
    }

    /** @param array<string, mixed> $distribucion */
    private function resumirDistribucion(array $distribucion): array
    {
        // Conserva solo los campos necesarios para pintar una tarjeta o fila del árbol.
        return [
            'id' => (string) ($distribucion['id'] ?? ''),
            'cuh' => (string) ($distribucion['cuh'] ?? ''),
            'ubicacion' => (string) ($distribucion['ubicacion'] ?? ''),
            'estado' => (string) ($distribucion['estado'] ?? ''),
            'codigo_estado' => $distribucion['codigoEstado'] ?? null,
            'cliente' => (string) ($distribucion['cliente'] ?? ''),
            'cliente_documento' => (string) ($distribucion['cliente_documento'] ?? ''),
            'precio_final' => $distribucion['precioFinal'] ?? null,
            'moneda' => (string) ($distribucion['moneda'] ?? ''),
            'proyecto' => (string) ($distribucion['proyecto'] ?? ''),
            'zona' => (string) ($distribucion['zona'] ?? ''),
            'bloque' => (string) ($distribucion['bloque'] ?? ''),
            'nivel' => (string) ($distribucion['nivel'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $distribucion */
    private function detallarDistribucion(array $distribucion): array
    {
        // El detalle parte del resumen y agrega las medidas y la glosa que se muestran al seleccionar un lote.
        return $this->resumirDistribucion($distribucion) + [
            'nombre' => (string) ($distribucion['distribucion'] ?? ''),
            'area' => $distribucion['area'] ?? null,
            'frente' => $distribucion['frente'] ?? null,
            'derecha' => $distribucion['derecha'] ?? null,
            'izquierda' => $distribucion['izquierda'] ?? null,
            'fondo' => $distribucion['fondo'] ?? null,
            'perimetro' => $distribucion['perimetro'] ?? null,
            'dimensiones' => (string) ($distribucion['dimensiones'] ?? ''),
            'precio' => $distribucion['precio'] ?? null,
            'precio_final_sin_bono' => $distribucion['precioFinalSinBono'] ?? null,
            'glosa' => (string) ($distribucion['glosa'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $venta */
    private function resumirVenta(array $venta): array
    {
        // Expone un resumen comercial, no todo el almacenamiento interno de la venta.
        return [
            'codigo' => (string) ($venta['codigo'] ?? ''),
            'tipo_pago' => (string) ($venta['tipo_pago'] ?? ''),
            'precio_venta' => $venta['precio_venta'] ?? null,
            'monto_inicial' => $venta['monto_inicial'] ?? null,
            'numero_cuotas' => $venta['numero_cuotas'] ?? 0,
            'tasa_anual' => $venta['tasa_anual'] ?? 0,
            'fecha_venta' => (string) ($venta['fecha_venta'] ?? ''),
        ];
    }
}
