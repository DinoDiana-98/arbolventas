<?php

namespace App\Modules\Clientes\Infraestructura\Json;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

final class RepositorioDeClientesJson implements RepositorioDeClientes
{
    public function buscar(string $criterio = ''): array
    {
        $criterio = mb_strtolower(trim($criterio));

        return array_values(array_filter($this->leerClientes(), static function (array $cliente) use ($criterio): bool {
            return $criterio === ''
                || str_contains(mb_strtolower($cliente['documento']), $criterio)
                || str_contains(mb_strtolower($cliente['nombre']), $criterio);
        }));
    }

    public function obtenerPorDocumento(string $documento): ?array
    {
        foreach ($this->leerClientes() as $cliente) {
            if ($cliente['documento'] === $documento) {
                return $cliente;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $cliente */
    public function guardar(array $cliente): void
    {
        $clientes = $this->leerClientes();

        if ($this->obtenerPorDocumento((string) $cliente['documento'])) {
            throw new RuntimeException('Ya existe un cliente con este documento.');
        }

        $clientes[] = $cliente;

        if (File::put(
            resource_path('datos/clientes.json'),
            json_encode($clientes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ) === false) {
            throw new RuntimeException('No se pudo guardar el cliente en el archivo JSON.');
        }
    }

    /** @return list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    private function leerClientes(): array
    {
        try {
            /** @var list<array{documento: string, nombre: string, telefono: string, correo: string}> $clientes */
            $clientes = json_decode(File::get(resource_path('datos/clientes.json')), true, 512, JSON_THROW_ON_ERROR);

            return $clientes;
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo JSON de clientes no es válido.', previous: $exception);
        }
    }
}
