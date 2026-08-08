<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Expone una simulación financiera sin persistir una venta.
 *
 * Es útil para que la pantalla, el botón temporal de C# o una futura aplicación móvil
 * consulten el mismo cálculo antes de confirmar una operación.
 */
final class FinanciamientoController extends Controller
{
    // Recibe la calculadora central; así esta ruta no copia ninguna fórmula financiera.
    public function __construct(private readonly CalcularFinanciamiento $calcularFinanciamiento) {}

    // Atiende POST /api/v1/financiamientos/simular y devuelve un cronograma sin guardar una venta.
    public function store(Request $request): JsonResponse
    {
        // Valida el contrato público; los límites de negocio adicionales viven en el caso de uso.
        $datos = $request->validate([
            'capital' => ['required', 'numeric', 'min:0'],
            'numero_cuotas' => ['required', 'integer', 'min:1', 'max:360'],
            'tea' => ['required', 'numeric', 'min:0', 'max:100'],
            'gastos_administrativos' => ['nullable', 'numeric', 'min:0'],
            'tipo_interes' => ['nullable', 'string', 'max:30'],
            'meses_de_gracia' => ['nullable', 'integer', 'min:0', 'max:359'],
            'fecha_primera_cuota' => ['nullable', 'date_format:Y-m-d'],
            'base_interes_simple' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            // La simulación no guarda nada: solo devuelve el cronograma que luego una venta podría confirmar.
            $cronograma = $this->calcularFinanciamiento->ejecutar(
                (float) $datos['capital'],
                (int) $datos['numero_cuotas'],
                (float) $datos['tea'],
                (float) ($datos['gastos_administrativos'] ?? 0),
                (string) ($datos['tipo_interes'] ?? 'TEA'),
                (int) ($datos['meses_de_gracia'] ?? 0),
                $datos['fecha_primera_cuota'] ?? null,
                isset($datos['base_interes_simple']) ? (float) $datos['base_interes_simple'] : null,
            );
        } catch (DomainException $exception) {
            // Explica al consumidor que la solicitud es válida como JSON, pero no como regla financiera.
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'tem' => $this->calcularFinanciamiento->calcularTem((float) $datos['tea']),
                'cronograma' => $cronograma,
            ],
            'meta' => ['version' => 'v1'],
        ]);
    }
}
