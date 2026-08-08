<?php

namespace App\Modules\Ventas\Aplicacion;

use App\Modules\Ventas\Dominio\RepositorioDeParametrosFinancieros;

// Este caso de uso entrega a la pantalla las reglas financieras del proyecto elegido.
final class ObtenerParametrosFinancieros
{
    // El repositorio decide si los parámetros vienen de JSON, MySQL o una API externa.
    public function __construct(private readonly RepositorioDeParametrosFinancieros $repositorioDeParametrosFinancieros) {}

    /** @return array<string, mixed> */
    public function ejecutar(string $proyecto): array
    {
        // El caso de uso evita que pantallas, API y cálculos sepan dónde se guardan los parámetros.
        return $this->repositorioDeParametrosFinancieros->obtenerPorProyecto($proyecto);
    }
}
