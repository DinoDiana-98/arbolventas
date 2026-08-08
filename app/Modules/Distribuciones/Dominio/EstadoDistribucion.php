<?php

namespace App\Modules\Distribuciones\Dominio;

// Enum significa una lista cerrada: una distribución solo puede tener uno de estos estados.
enum EstadoDistribucion: string
{
    case Libre = 'Libre';
    case Crm = 'CRM';
    case SeparadoEmpresa = 'Separado Empresa';
    case SeparadoCliente = 'Separado Cliente';
    case SeparadoWeb = 'Separado Web';
    case Entregado = 'Entregado';
    case Vendido = 'Vendido';
    case OtrosUsos = 'Otros Usos';

    public static function desdeEtiqueta(string $estado): self
    {
        return self::tryFrom($estado)
            ?? throw new \InvalidArgumentException("Estado de distribucion no reconocido: {$estado}");
    }

    public function permiteVenta(): bool
    {
        return in_array($this, [
            self::Libre,
            self::Crm,
            self::SeparadoEmpresa,
            self::SeparadoCliente,
            self::SeparadoWeb,
        ], true);
    }

    /** @return list<self> */
    public function transicionesPermitidas(): array
    {
        // Esta matriz define el ciclo de vida del distribucion y es la única fuente para validar cambios de estado.
        return match ($this) {
            self::Libre => [
                self::SeparadoEmpresa,
                self::SeparadoCliente,
                self::SeparadoWeb,
                self::OtrosUsos,
                self::Vendido,
            ],
            self::Crm => [self::Vendido],
            self::SeparadoEmpresa,
            self::SeparadoWeb,
            self::OtrosUsos => [self::Libre, self::Vendido],
            self::SeparadoCliente => [self::Vendido],
            self::Vendido => [self::Entregado],
            self::Entregado => [],
        };
    }

    public function puedeCambiarA(self $destino): bool
    {
        return in_array($destino, $this->transicionesPermitidas(), true);
    }

    public function requiereMotivo(): bool
    {
        // Estos estados necesitan una explicación comercial u operativa en la glosa del distribucion.
        return in_array($this, [self::SeparadoEmpresa, self::OtrosUsos], true);
    }

    public function muestraDatosDeCliente(): bool
    {
        return in_array($this, [self::SeparadoCliente, self::Vendido, self::Entregado], true);
    }
}
