<?php

namespace App\Modules\Contratos\Dominio;

/**
 * Es la puerta de entrada a los datos fijos que C# obtenía desde Parametros:
 * empresa, RUC y forma de nombrar al comprador.
 *
 * Mientras trabajamos con JSON, esos datos viven en un archivo. Cuando llegue
 * la conexión real, se cambiará solo esta implementación por otra que consulte
 * la API o la base de datos autorizada; el generador del contrato no cambia.
 */
interface RepositorioDeConfiguracionDeContrato
{
    /** @return array<string, mixed> */
    public function obtenerParaProyecto(string $proyecto): array;
}
