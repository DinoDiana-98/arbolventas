<?php

namespace App\Modules\Distribuciones\Infraestructura\Json;

use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

final class RepositorioDeDistribucionesJson implements RepositorioDeDistribuciones
{
    private string $rutaDistribuciones;

    public function __construct()
    {
        $this->rutaDistribuciones = storage_path('app/demostracion/distribuciones.json');
    }

    public function buscar(array $filtros = []): array
    {
        $busqueda = mb_strtolower(trim((string) ($filtros['busqueda'] ?? '')));

        return array_values(array_filter($this->leerDistribuciones(), function (array $distribucion) use ($filtros, $busqueda): bool {
            $coincideBusqueda = $busqueda === ''
                || str_contains(mb_strtolower((string) $distribucion['id']), $busqueda)
                || str_contains(mb_strtolower((string) ($distribucion['cliente'] ?? '')), $busqueda)
                || str_contains(mb_strtolower((string) ($distribucion['cliente_documento'] ?? '')), $busqueda);

            return $coincideBusqueda
                && $this->coincide($distribucion, 'proyecto', $filtros['proyecto'] ?? null)
                && $this->coincide($distribucion, 'zona', $filtros['zona'] ?? null)
                && $this->coincide($distribucion, 'bloque', $filtros['bloque'] ?? null)
                && $this->coincide($distribucion, 'nivel', $filtros['nivel'] ?? null);
        }));
    }

    public function obtenerPorId(string $id): ?array
    {
        foreach ($this->leerDistribuciones() as $distribucion) {
            if ($distribucion['id'] === $id) {
                return $distribucion;
            }
        }

        return null;
    }

    public function obtenerCatalogos(): array
    {
        return $this->leerJson(resource_path('datos/catalogos.json'));
    }

    public function guardar(array $distribucion): void
    {
        $distribuciones = $this->leerDistribuciones();
        $encontrado = false;

        foreach ($distribuciones as $indice => $existente) {
            if ($existente['id'] === $distribucion['id']) {
                $distribuciones[$indice] = $distribucion;
                $encontrado = true;
                break;
            }
        }

        if (! $encontrado) {
            throw new RuntimeException('No se puede guardar una distribución inexistente.');
        }

        $this->escribirJson($this->rutaDistribuciones, $distribuciones);
    }

    /** @return list<array<string, mixed>> */
    private function leerDistribuciones(): array
    {
        $this->prepararDatosDeDemostracion();

        return $this->leerJson($this->rutaDistribuciones);
    }

    private function prepararDatosDeDemostracion(): void
    {
        if (File::exists($this->rutaDistribuciones)) {
            return;
        }

        $this->migrarArchivoDeDistribucionesExistente();

        if (File::exists($this->rutaDistribuciones)) {
            return;
        }

        // La plantilla en resources es inmutable; la copia en storage concentra los cambios de la demo.
        $plantilla = resource_path('datos/distribuciones.json');

        if (! File::exists($plantilla)) {
            throw new RuntimeException('No existe la plantilla JSON de distribuciones.');
        }

        File::ensureDirectoryExists(dirname($this->rutaDistribuciones));
        File::copy($plantilla, $this->rutaDistribuciones);
    }

    private function migrarArchivoDeDistribucionesExistente(): void
    {
        $directorio = dirname($this->rutaDistribuciones);

        if (! File::isDirectory($directorio)) {
            return;
        }

        foreach (File::files($directorio) as $archivo) {
            if ($archivo->getPathname() === $this->rutaDistribuciones || $archivo->getExtension() !== 'json') {
                continue;
            }

            $contenido = $this->leerJson($archivo->getPathname());
            $primeraDistribucion = $contenido[0] ?? null;

            if (! is_array($primeraDistribucion)
                || ! isset($primeraDistribucion['id'], $primeraDistribucion['estado'], $primeraDistribucion['proyecto'])) {
                continue;
            }

            File::copy($archivo->getPathname(), $this->rutaDistribuciones);

            return;
        }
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

    private function coincide(array $distribucion, string $campo, mixed $valor): bool
    {
        // Un filtro vacío no restringe resultados, lo que permite aplicar filtros jerárquicos parciales.
        return blank($valor) || ($distribucion[$campo] ?? null) === $valor;
    }
}
