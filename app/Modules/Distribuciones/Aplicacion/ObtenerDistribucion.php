<?php

namespace App\Modules\Distribuciones\Aplicacion;

use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;

final class ObtenerDistribucion
{
    public function __construct(private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones) {}

    /** @return array<string, mixed>|null */
    public function ejecutar(?string $id): ?array
    {
        return filled($id) ? $this->repositorioDeDistribuciones->obtenerPorId($id) : null;
    }
}
