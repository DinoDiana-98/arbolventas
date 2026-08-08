<?php

namespace App\Modules\Contratos\Infraestructura\Json;

use App\Modules\Contratos\Dominio\RepositorioDeConfiguracionDeContrato;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

/**
 * Fuente temporal de los datos fijos de un contrato.
 *
 * En FrmFichaRegistro.cs C# tomaba estos valores de Parametros y de la ficha
 * del proyecto antes de abrir Word. Aquí los leemos desde JSON para poder
 * probar todo el flujo sin conexión. No contiene contraseñas ni conexiones.
 */
final class RepositorioDeConfiguracionDeContratoJson implements RepositorioDeConfiguracionDeContrato
{
    public function obtenerParaProyecto(string $proyecto): array
    {
        $ruta = resource_path('datos/parametros-contrato.json');

        if (! File::exists($ruta)) {
            throw new RuntimeException('No existe la configuración JSON para imprimir contratos.');
        }

        try {
            /** @var array<string, array<string, mixed>> $configuracion */
            $configuracion = json_decode(File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('La configuración JSON de contratos no es válida.', previous: $exception);
        }

        // Primero se toma la configuración común; después el proyecto puede reemplazar solo lo que necesite.
        return array_merge(
            $configuracion['por_defecto'] ?? [],
            $configuracion[mb_strtolower(trim($proyecto))] ?? [],
        );
    }
}
