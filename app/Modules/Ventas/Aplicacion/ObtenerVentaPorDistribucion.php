<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Ventas\Dominio\RepositorioDeVentas;

final class ObtenerVentaPorDistribucion
{
    public function __construct(private readonly RepositorioDeVentas $repositorioDeVentas) {}

    /** @return array<string, mixed>|null */
    public function ejecutar(string $distribucionId): ?array
    {
        return $this->repositorioDeVentas->obtenerPorDistribucion($distribucionId);
    }
}
