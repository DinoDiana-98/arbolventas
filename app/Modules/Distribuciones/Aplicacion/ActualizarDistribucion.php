<?php

namespace App\Modules\Distribuciones\Aplicacion;

use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use DomainException;

final class ActualizarDistribucion
{
    private const CAMPOS_EDITABLES = ['ubicacion', 'distribucion', 'cliente', 'cliente_documento', 'glosa'];

    public function __construct(private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones) {}

    /** @param array<string, mixed> $datos */
    public function ejecutar(string $id, array $datos): array
    {
        $distribucion = $this->repositorioDeDistribuciones->obtenerPorId($id)
            ?? throw new DomainException('El distribucion seleccionado ya no existe.');

        // La lista blanca impide que la edición de detalle altere estado, precio o identidad del distribucion.
        foreach (self::CAMPOS_EDITABLES as $campo) {
            if (array_key_exists($campo, $datos)) {
                $distribucion[$campo] = trim((string) $datos[$campo]);
            }
        }

        $this->repositorioDeDistribuciones->guardar($distribucion);

        return $distribucion;
    }
}
