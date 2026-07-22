<?php

namespace App\Modules\Clientes\Dominio;

interface RepositorioDeClientes
{
    /** @return list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    public function buscar(string $criterio = ''): array;

    /** @return array{documento: string, nombre: string, telefono: string, correo: string}|null */
    public function obtenerPorDocumento(string $documento): ?array;

    /** @param array<string, mixed> $cliente */
    public function guardar(array $cliente): void;
}
