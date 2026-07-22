<?php

namespace App\Modules\Clientes\Aplicacion;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;

final class ObtenerCliente
{
    public function __construct(private readonly RepositorioDeClientes $repositorioDeClientes) {}

    /** @return array{documento: string, nombre: string, telefono: string, correo: string}|null */
    public function ejecutar(string $documento): ?array
    {
        return $this->repositorioDeClientes->obtenerPorDocumento($documento);
    }
}
