<?php

namespace App\Modules\Lotes\Dominio;

enum EstadoLote: string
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
            ?? throw new \InvalidArgumentException("Estado de lote no reconocido: {$estado}");
    }

    public function permiteVenta(): bool
    {
        return $this === self::Libre;
    }
}
