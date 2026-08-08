<?php

namespace App\Modules\Distribuciones\Dominio;

interface RepositorioDeDistribuciones
{
    /** @return list<array<string, mixed>> */
    public function buscar(array $filtros = []): array;

    /** @return array<string, mixed>|null */
    public function obtenerPorId(string $id): ?array;

    /** @return array<string, mixed> */
    public function obtenerCatalogos(): array;

    /** @param array<string, mixed> $distribucion */
    public function guardar(array $distribucion): void;
}
