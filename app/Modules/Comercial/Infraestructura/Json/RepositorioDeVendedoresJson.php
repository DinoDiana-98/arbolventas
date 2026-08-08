<?php

namespace App\Modules\Comercial\Infraestructura\Json;

use App\Modules\Comercial\Dominio\RepositorioDeVendedores;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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
        $criterio = $this->normalizar($criterio);

        return array_values(array_filter($this->listar(), function (array $vendedor) use ($criterio): bool {
            return $criterio === ''
                || str_contains($this->normalizar((string) $vendedor['documento']), $criterio)
                || str_contains($this->normalizar((string) $vendedor['nombre']), $criterio);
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

    private function normalizar(string $valor): string
    {
        return Str::ascii(mb_strtolower(trim($valor)));
    }
}
