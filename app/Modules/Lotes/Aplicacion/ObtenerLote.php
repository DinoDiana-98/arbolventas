<?php

namespace App\Modules\Lotes\Aplicacion;

use App\Modules\Lotes\Dominio\RepositorioDeLotes;

final class ObtenerLote
{
    public function __construct(private readonly RepositorioDeLotes $repositorioDeLotes) {}

    /** @return array<string, mixed>|null */
    public function ejecutar(?string $id): ?array
    {
        return filled($id) ? $this->repositorioDeLotes->obtenerPorId($id) : null;
    }
}
