<?php

namespace App\Modules\Ventas\Infraestructura\Json;

use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use Illuminate\Support\Facades\File;
use JsonException;
use RuntimeException;

final class RepositorioDeVentasJson implements RepositorioDeVentas
{
    private string $rutaVentas;

    public function __construct()
    {
        $this->rutaVentas = storage_path('app/demostracion/ventas.json');
    }

    public function guardar(array $venta): void
    {
        $ventas = $this->leerVentas();

        foreach ($ventas as $indice => $existente) {
            if ($existente['codigo'] === $venta['codigo']) {
                $ventas[$indice] = $venta;
                $this->escribirVentas($ventas);

                return;
            }
        }

        $ventas[] = $venta;
        $this->escribirVentas($ventas);
    }

    public function obtenerPorCodigo(string $codigo): ?array
    {
        foreach ($this->leerVentas() as $venta) {
            if ($venta['codigo'] === $codigo) {
                return $venta;
            }
        }

        return null;
    }

    public function obtenerPorLote(string $loteId): ?array
    {
        foreach ($this->leerVentas() as $venta) {
            if ($venta['lote_id'] === $loteId) {
                return $venta;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private function leerVentas(): array
    {
        if (! File::exists($this->rutaVentas)) {
            return [];
        }

        try {
            return json_decode(File::get($this->rutaVentas), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('El archivo JSON de ventas no es válido.', previous: $exception);
        }
    }

    /** @param list<array<string, mixed>> $ventas */
    private function escribirVentas(array $ventas): void
    {
        File::ensureDirectoryExists(dirname($this->rutaVentas));

        if (File::put($this->rutaVentas, json_encode($ventas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), true) === false) {
            throw new RuntimeException('No se pudo guardar la venta en JSON.');
        }
    }
}
