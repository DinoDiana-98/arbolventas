<?php

namespace App\Modules\Ventas\Dominio;

interface RepositorioDeVentas
{
    /** @param array<string, mixed> $venta */
    public function guardar(array $venta): void;

    /** @return array<string, mixed>|null */
    public function obtenerPorCodigo(string $codigo): ?array;

    /** @return array<string, mixed>|null */
    public function obtenerPorDistribucion(string $distribucionId): ?array;
}
