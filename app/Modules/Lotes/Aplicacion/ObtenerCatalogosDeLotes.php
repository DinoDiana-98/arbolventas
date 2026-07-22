<?php

namespace App\Modules\Lotes\Aplicacion;

use App\Modules\Lotes\Dominio\RepositorioDeLotes;

final class ObtenerCatalogosDeLotes
{
    public function __construct(private readonly RepositorioDeLotes $repositorioDeLotes) {}

    /** @return array<string, mixed> */
    public function ejecutar(): array
    {
        return $this->repositorioDeLotes->obtenerCatalogos();
    }
}
