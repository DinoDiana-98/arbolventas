<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Ventas\Dominio\RepositorioDeVentas;

final class ObtenerVenta
{
    public function __construct(private readonly RepositorioDeVentas $repositorioDeVentas) {}

    /** @return array<string, mixed>|null */
    public function ejecutar(string $codigo): ?array
    {
        return $this->repositorioDeVentas->obtenerPorCodigo($codigo);
    }
}
