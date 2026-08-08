<?php

namespace App\Modules\Distribuciones\Aplicacion;

use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;

final class ObtenerCatalogosDeDistribuciones
{
    public function __construct(private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones) {}

    /** @return array<string, mixed> */
    public function ejecutar(): array
    {
        return $this->repositorioDeDistribuciones->obtenerCatalogos();
    }
}
