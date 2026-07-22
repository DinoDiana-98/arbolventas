<?php

namespace App\Modules\Clientes\Aplicacion;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;

final class RegistrarCliente
{
    public function __construct(private readonly RepositorioDeClientes $repositorioDeClientes) {}

    /** @param array<string, mixed> $datos */
    public function ejecutar(array $datos): array
    {
        $nombres = trim((string) ($datos['nombres'] ?? ''));
        $apellidoPaterno = trim((string) ($datos['apellido_paterno'] ?? ''));
        $apellidoMaterno = trim((string) ($datos['apellido_materno'] ?? ''));
        $razonSocial = trim((string) ($datos['razon_social'] ?? ''));

        $nombre = $razonSocial !== ''
            ? $razonSocial
            : trim(implode(' ', array_filter([$nombres, $apellidoPaterno, $apellidoMaterno])));

        $cliente = [
            ...$datos,
            'codigo' => trim((string) ($datos['codigo'] ?? '')),
            'documento' => trim((string) $datos['documento']),
            'nombre' => $nombre,
            'telefono' => trim((string) ($datos['telefono'] ?? '')),
            'correo' => trim((string) ($datos['correo'] ?? '')),
        ];

        $this->repositorioDeClientes->guardar($cliente);

        return $cliente;
    }
}
