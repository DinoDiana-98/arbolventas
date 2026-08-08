<?php

namespace App\Modules\Clientes\Infraestructura\Json;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;

final class RepositorioDeClientesJson implements RepositorioDeClientes
{
    private string $rutaClientes;

    public function __construct()
    {
        // La plantilla de resources solo sirve para iniciar la demo; los cambios viven en storage.
        $this->rutaClientes = storage_path('app/demostracion/clientes.json');
    }

    public function buscar(string $criterio = ''): array
    {
        $criterio = $this->normalizar($criterio);

        return array_values(array_map($this->presentarCliente(...), array_filter($this->leerClientes(), function (array $cliente) use ($criterio): bool {
            return $criterio === ''
                || str_contains($this->normalizar((string) $cliente['documento']), $criterio)
                || str_contains($this->normalizar((string) $cliente['nombre']), $criterio);
        })));
    }

    public function obtenerPorDocumento(string $documento): ?array
    {
        foreach ($this->leerClientes() as $cliente) {
            if ($cliente['documento'] === $documento) {
                return $this->presentarCliente($cliente);
            }
        }

        return null;
    }

    /** @param array<string, mixed> $cliente */
    public function guardar(array $cliente): void
    {
        $clientes = $this->leerClientes();

        // El documento identifica al cliente y evita duplicar registros por error.
        if (collect($clientes)->contains('documento', (string) $cliente['documento'])) {
            throw new RuntimeException('Ya existe un cliente con este documento.');
        }

        $clientes[] = $cliente;

        $this->escribirClientes($clientes);
    }

    /** @return list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    private function leerClientes(): array
    {
        $this->prepararDatosDeDemostracion();

        try {
            /** @var list<array{documento: string, nombre: string, telefono: string, correo: string}> $clientes */
            $clientes = json_decode(File::get($this->rutaClientes), true, 512, JSON_THROW_ON_ERROR);

            return $clientes;
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo JSON de clientes no es válido.', previous: $exception);
        }
    }

    private function prepararDatosDeDemostracion(): void
    {
        if (File::exists($this->rutaClientes)) {
            return;
        }

        // En la primera consulta se genera una copia editable de los datos base.
        $plantilla = resource_path('datos/clientes.json');

        if (! File::exists($plantilla)) {
            throw new RuntimeException('No existe la plantilla JSON de clientes.');
        }

        File::ensureDirectoryExists(dirname($this->rutaClientes));
        File::copy($plantilla, $this->rutaClientes);
    }

    /** @param list<array<string, mixed>> $clientes */
    private function escribirClientes(array $clientes): void
    {
        // Se reescribe el arreglo completo para conservar un JSON legible y consistente.
        if (File::put(
            $this->rutaClientes,
            json_encode($clientes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ) === false) {
            throw new RuntimeException('No se pudo guardar el cliente en el archivo JSON.');
        }
    }

    private function normalizar(string $valor): string
    {
        // Buscar "maria" y "María" debe llevar al mismo cliente.
        return Str::ascii(mb_strtolower(trim($valor)));
    }

    /** @param array<string, mixed> $cliente */
    private function presentarCliente(array $cliente): array
    {
        // La venta conserva el nombre histórico "telefono" en memoria, aunque el dato persistido es celular.
        $cliente['telefono'] = (string) ($cliente['celular'] ?? $cliente['telefono'] ?? '');

        return $cliente;
    }
}
