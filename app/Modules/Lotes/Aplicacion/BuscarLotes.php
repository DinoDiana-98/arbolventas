<?php

namespace App\Modules\Lotes\Aplicacion;

use App\Modules\Lotes\Dominio\RepositorioDeLotes;

final class BuscarLotes
{
    public function __construct(private readonly RepositorioDeLotes $repositorioDeLotes) {}

    /** @return list<array<string, mixed>> */
    public function ejecutar(array $filtros = []): array
    {
        return $this->repositorioDeLotes->buscar($filtros);
    }
}
