<?php

namespace App\Modules\Comercial\Aplicacion;

use App\Modules\Comercial\Dominio\RepositorioDeVendedores;

final class ListarVendedores
{
    public function __construct(private readonly RepositorioDeVendedores $repositorioDeVendedores) {}

    /** @return list<array{documento: string, nombre: string}> */
    public function ejecutar(): array
    {
        return $this->repositorioDeVendedores->listar();
    }
}
