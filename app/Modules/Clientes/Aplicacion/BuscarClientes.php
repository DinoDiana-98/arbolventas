<?php

namespace App\Modules\Clientes\Aplicacion;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;

final class BuscarClientes
{
    public function __construct(private readonly RepositorioDeClientes $repositorioDeClientes) {}

    /** @return list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    public function ejecutar(string $criterio = ''): array
    {
        return $this->repositorioDeClientes->buscar($criterio);
    }
}
