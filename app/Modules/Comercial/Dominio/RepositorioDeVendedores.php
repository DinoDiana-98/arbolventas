<?php

namespace App\Modules\Comercial\Dominio;

interface RepositorioDeVendedores
{
    /** @return list<array{documento: string, nombre: string}> */
    public function listar(): array;

    /** @return list<array{documento: string, nombre: string}> */
    public function buscar(string $criterio): array;

    /** @return array{documento: string, nombre: string}|null */
    public function obtenerPorDocumento(string $documento): ?array;
}
