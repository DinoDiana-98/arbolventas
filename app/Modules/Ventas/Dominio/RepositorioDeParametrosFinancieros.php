<?php

namespace App\Modules\Ventas\Dominio;

/**
 * Puerto para obtener las reglas financieras de cada proyecto.
 * JSON lo implementa hoy y MySQL o la API corporativa lo implementarán después.
 */
interface RepositorioDeParametrosFinancieros
{
    /** @return array<string, mixed> */
    public function obtenerPorProyecto(string $proyecto): array;
}
