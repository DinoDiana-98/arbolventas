<?php

namespace App\Modules\Distribuciones\Aplicacion;

use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use DomainException;

final class CambiarEstadoDeDistribucion
{
    public function __construct(private readonly RepositorioDeDistribuciones $repositorioDeDistribuciones) {}

    public function ejecutar(string $id, EstadoDistribucion $destino, ?string $motivo = null): array
    {
        $distribucion = $this->repositorioDeDistribuciones->obtenerPorId($id)
            ?? throw new DomainException('El distribucion seleccionado ya no existe.');

        $origen = EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']);

        // Las transiciones permitidas se concentran en el enum para no dispersar reglas de negocio.
        if (! $origen->puedeCambiarA($destino)) {
            throw new DomainException("No se permite cambiar un distribucion {$origen->value} a {$destino->value}.");
        }

        $motivo = trim((string) $motivo);

        if ($destino->requiereMotivo() && $motivo === '') {
            throw new DomainException("Debes indicar un motivo para cambiar el distribucion a {$destino->value}.");
        }

        $distribucion['estado'] = $destino->value;

        // La glosa conserva la justificación exigida por los estados que requieren trazabilidad.
        if ($destino->requiereMotivo()) {
            $distribucion['glosa'] = $motivo;
        }

        $this->repositorioDeDistribuciones->guardar($distribucion);

        return $distribucion;
    }
}
