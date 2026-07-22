<?php

namespace App\Modules\Lotes\Aplicacion;

use App\Modules\Lotes\Dominio\RepositorioDeLotes;
use DomainException;

final class ActualizarLote
{
    private const CAMPOS_EDITABLES = ['ubicacion', 'distribucion', 'cliente', 'glosa'];

    public function __construct(private readonly RepositorioDeLotes $repositorioDeLotes) {}

    /** @param array<string, mixed> $datos */
    public function ejecutar(string $id, array $datos): array
    {
        $lote = $this->repositorioDeLotes->obtenerPorId($id)
            ?? throw new DomainException('El lote seleccionado ya no existe.');

        foreach (self::CAMPOS_EDITABLES as $campo) {
            if (array_key_exists($campo, $datos)) {
                $lote[$campo] = trim((string) $datos[$campo]);
            }
        }

        $this->repositorioDeLotes->guardar($lote);

        return $lote;
    }
}
