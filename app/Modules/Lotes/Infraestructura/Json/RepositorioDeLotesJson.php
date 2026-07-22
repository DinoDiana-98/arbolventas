<?php

namespace App\Modules\Lotes\Infraestructura\Json;

use App\Modules\Lotes\Dominio\RepositorioDeLotes;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

final class RepositorioDeLotesJson implements RepositorioDeLotes
{
    private string $rutaLotes;

    public function __construct()
    {
        $this->rutaLotes = storage_path('app/demostracion/lotes.json');
    }

    public function buscar(array $filtros = []): array
    {
        $busqueda = mb_strtolower(trim((string) ($filtros['busqueda'] ?? '')));

        return array_values(array_filter($this->leerLotes(), function (array $lote) use ($filtros, $busqueda): bool {
            $coincideBusqueda = $busqueda === ''
                || str_contains(mb_strtolower((string) $lote['id']), $busqueda)
                || str_contains(mb_strtolower((string) ($lote['cliente'] ?? '')), $busqueda);

            return $coincideBusqueda
                && $this->coincide($lote, 'proyecto', $filtros['proyecto'] ?? null)
                && $this->coincide($lote, 'zona', $filtros['zona'] ?? null)
                && $this->coincide($lote, 'bloque', $filtros['bloque'] ?? null)
                && $this->coincide($lote, 'nivel', $filtros['nivel'] ?? null);
        }));
    }

    public function obtenerPorId(string $id): ?array
    {
        foreach ($this->leerLotes() as $lote) {
            if ($lote['id'] === $id) {
                return $lote;
            }
        }

        return null;
    }

    public function obtenerCatalogos(): array
    {
        return $this->leerJson(resource_path('datos/catalogos.json'));
    }

    public function guardar(array $lote): void
    {
        $lotes = $this->leerLotes();
        $encontrado = false;

        foreach ($lotes as $indice => $existente) {
            if ($existente['id'] === $lote['id']) {
                $lotes[$indice] = $lote;
                $encontrado = true;
                break;
            }
        }

        if (! $encontrado) {
            throw new RuntimeException('No se puede guardar un lote inexistente.');
        }

        $this->escribirJson($this->rutaLotes, $lotes);
    }

    /** @return list<array<string, mixed>> */
    private function leerLotes(): array
    {
        $this->prepararDatosDeDemostracion();

        return $this->leerJson($this->rutaLotes);
    }

    private function prepararDatosDeDemostracion(): void
    {
        if (File::exists($this->rutaLotes)) {
            return;
        }

        $plantilla = resource_path('datos/lotes.json');

        if (! File::exists($plantilla)) {
            throw new RuntimeException('No existe la plantilla JSON de lotes.');
        }

        File::ensureDirectoryExists(dirname($this->rutaLotes));
        File::copy($plantilla, $this->rutaLotes);
    }

    /** @return array<string, mixed>|list<array<string, mixed>> */
    private function leerJson(string $ruta): array
    {
        try {
            return json_decode(File::get($ruta), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("El archivo JSON [{$ruta}] no es válido.", previous: $exception);
        }
    }

    /** @param array<string, mixed>|list<array<string, mixed>> $contenido */
    private function escribirJson(string $ruta, array $contenido): void
    {
        File::ensureDirectoryExists(dirname($ruta));

        if (File::put($ruta, json_encode($contenido, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), true) === false) {
            throw new RuntimeException("No se pudo escribir el archivo JSON [{$ruta}].");
        }
    }

    private function coincide(array $lote, string $campo, mixed $valor): bool
    {
        return blank($valor) || ($lote[$campo] ?? null) === $valor;
    }
}
