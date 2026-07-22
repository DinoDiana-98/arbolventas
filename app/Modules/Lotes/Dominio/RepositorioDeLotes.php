<?php

namespace App\Modules\Lotes\Dominio;

interface RepositorioDeLotes
{
    /** @return list<array<string, mixed>> */
    public function buscar(array $filtros = []): array;

    /** @return array<string, mixed>|null */
    public function obtenerPorId(string $id): ?array;

    /** @return array<string, mixed> */
    public function obtenerCatalogos(): array;

    /** @param array<string, mixed> $lote */
    public function guardar(array $lote): void;
}
