<?php

namespace App\Modules\Comercial\Aplicacion;

use App\Modules\Comercial\Dominio\RepositorioDeVendedores;

final class ObtenerVendedor
{
    public function __construct(private readonly RepositorioDeVendedores $repositorioDeVendedores) {}

    /** @return array{documento: string, nombre: string}|null */
    public function ejecutar(string $documento): ?array
    {
        return $this->repositorioDeVendedores->obtenerPorDocumento($documento);
    }
}
