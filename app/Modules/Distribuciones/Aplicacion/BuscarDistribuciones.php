<?php

namespace App\Modules\Distribuciones\Aplicacion;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;
use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use Illuminate\Support\Str;

final class BuscarDistribuciones
{
    public function __construct(
        private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones,
        private readonly RepositorioDeClientes $repositorioDeClientes,
    ) {}

    /** @return list<array<string, mixed>> */
    public function ejecutar(array $filtros = []): array
    {
        // Sin texto se mantiene el comportamiento habitual: consultar el nivel elegido.
        $busqueda = $this->normalizar((string) ($filtros['busqueda'] ?? ''));

        if ($busqueda === '') {
            return $this->repositorioDeDistribuciones->buscar($filtros);
        }

        // La búsqueda se resuelve contra todos las distribuciones para encontrar un código o cliente sin depender del nivel abierto.
        unset($filtros['busqueda']);
        $documentosRelacionados = array_column(
            array_filter(
                $this->repositorioDeClientes->buscar(),
                fn (array $cliente): bool => $this->coincideCliente($cliente, $busqueda),
            ),
            'documento',
        );

        return array_values(array_filter(
            $this->repositorioDeDistribuciones->buscar($filtros),
            fn (array $distribucion): bool => $this->coincideConBusqueda($distribucion, $busqueda, $documentosRelacionados),
        ));
    }

    /** @param array<string, mixed> $distribucion @param list<string> $documentosRelacionados */
    private function coincideConBusqueda(array $distribucion, string $busqueda, array $documentosRelacionados): bool
    {
        // Los textos buscan prefijos de código; los números pueden estar en cualquier posición del código o documento.
        return $this->coincideCodigoDistribucion((string) ($distribucion['id'] ?? ''), $busqueda)
            || $this->coincideCliente([
                'nombre' => (string) ($distribucion['cliente'] ?? ''),
                'documento' => (string) ($distribucion['cliente_documento'] ?? ''),
            ], $busqueda)
            || in_array((string) ($distribucion['cliente_documento'] ?? ''), $documentosRelacionados, true);
    }

    /** @param array{nombre: string, documento: string} $cliente */
    private function coincideCliente(array $cliente, string $busqueda): bool
    {
        if (ctype_digit($busqueda)) {
            return str_contains($this->normalizar($cliente['documento']), $busqueda);
        }

        return $this->empiezaEnUnaPalabra($cliente['nombre'], $busqueda);
    }

    private function coincideCodigoDistribucion(string $codigo, string $busqueda): bool
    {
        $codigo = $this->normalizar($codigo);

        if (ctype_digit($busqueda)) {
            return str_contains($codigo, $busqueda);
        }

        $fragmento = trim($busqueda, '-');

        // Un código puede buscarse completo (AS), por zona (N) o por bloque y nivel (B1).
        return str_starts_with($codigo, $busqueda)
            || str_contains($codigo, "-{$fragmento}-")
            || str_ends_with($codigo, "-{$fragmento}");
    }

    private function empiezaEnUnaPalabra(string $texto, string $busqueda): bool
    {
        // El espacio inicial permite buscar "Ramírez" o "María" sin que "ra" coincida dentro de "demostración".
        return str_contains(' '.$this->normalizar($texto), ' '.$busqueda);
    }

    private function normalizar(string $valor): string
    {
        // Evita que las tildes o el uso de mayúsculas cambien el resultado de la búsqueda.
        return Str::ascii(mb_strtolower(trim($valor)));
    }
}
