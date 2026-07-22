<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Ventas\Dominio\RepositorioDeVentas;

final class ObtenerVentaPorLote
{
    public function __construct(private readonly RepositorioDeVentas $repositorioDeVentas) {}

    /** @return array<string, mixed>|null */
    public function ejecutar(string $loteId): ?array
    {
        return $this->repositorioDeVentas->obtenerPorLote($loteId);
    }
}
