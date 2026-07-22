<?php

namespace App\Modules\Comercial\Infraestructura\Json;

use App\Modules\Comercial\Dominio\RepositorioDeVendedores;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

final class RepositorioDeVendedoresJson implements RepositorioDeVendedores
{
    public function listar(): array
    {
        try {
            /** @var list<array{documento: string, nombre: string}> $vendedores */
            $vendedores = json_decode(File::get(resource_path('datos/vendedores.json')), true, 512, JSON_THROW_ON_ERROR);

            return $vendedores;
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo JSON de vendedores no es válido.', previous: $exception);
        }
    }

    public function buscar(string $criterio): array
    {
        $criterio = mb_strtolower(trim($criterio));

        return array_values(array_filter($this->listar(), static function (array $vendedor) use ($criterio): bool {
            return $criterio === ''
                || str_contains(mb_strtolower($vendedor['documento']), $criterio)
                || str_contains(mb_strtolower($vendedor['nombre']), $criterio);
        }));
    }

    public function obtenerPorDocumento(string $documento): ?array
    {
        foreach ($this->listar() as $vendedor) {
            if ($vendedor['documento'] === $documento) {
                return $vendedor;
            }
        }

        return null;
    }
}
