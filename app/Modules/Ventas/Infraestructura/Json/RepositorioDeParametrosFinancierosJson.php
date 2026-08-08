<?php

namespace App\Modules\Ventas\Infraestructura\Json;

use App\Modules\Ventas\Dominio\RepositorioDeParametrosFinancieros;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

// Implementación temporal: lee los parámetros desde un archivo JSON de demostración.
final class RepositorioDeParametrosFinancierosJson implements RepositorioDeParametrosFinancieros
{
    /** @return array<string, mixed> */
    public function obtenerPorProyecto(string $proyecto): array
    {
        $parametros = $this->leerParametros();

        // Permite que un proyecto tenga excepciones y mantiene un conjunto seguro de valores por defecto.
        return $parametros[$proyecto] ?? $parametros['por_defecto'];
    }

    /** @return array<string, array<string, mixed>> */
    private function leerParametros(): array
    {
        $ruta = resource_path('datos/parametros-financieros.json');

        try {
            /** @var array<string, array<string, mixed>> $parametros */
            $parametros = json_decode(File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo JSON de parámetros financieros no es válido.', previous: $exception);
        }

        if (! isset($parametros['por_defecto'])) {
            throw new RuntimeException('Falta la configuración financiera por defecto.');
        }

        return $parametros;
    }
}
