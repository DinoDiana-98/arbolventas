<?php

namespace App\Modules\Comercial\Aplicacion;

use App\Modules\Comercial\Dominio\RepositorioDeVendedores;

final class BuscarVendedores
{
    public function __construct(private readonly RepositorioDeVendedores $repositorioDeVendedores) {}

    /** @return list<array{documento: string, nombre: string}> */
    public function ejecutar(string $criterio = ''): array
    {
        return $this->repositorioDeVendedores->buscar($criterio);
    }
}
