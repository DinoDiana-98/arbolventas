@props(['lote', 'modo' => 'mapa', 'seleccionado' => false])

@php
    $estado = match ($lote['estado']) {
        'CRM' => 'crm',
        'Entregado' => 'entregado',
        'Libre' => 'libre',
        'Otros Usos' => 'otros-usos',
        'Separado Empresa' => 'separado-empresa',
        'Separado Cliente' => 'separado-cliente',
        'Separado Web' => 'separado-web',
        'Vendido' => 'vendido',
        default => 'libre',
    };

    $icono = match ($estado) {
        'crm' => \Filament\Support\Icons\Heroicon::OutlinedUserCircle,
        'entregado' => \Filament\Support\Icons\Heroicon::OutlinedCheckCircle,
        'libre' => \Filament\Support\Icons\Heroicon::OutlinedPlusCircle,
        'otros-usos' => \Filament\Support\Icons\Heroicon::OutlinedSquares2x2,
        'separado-empresa' => \Filament\Support\Icons\Heroicon::OutlinedBuildingOffice2,
        'separado-cliente' => \Filament\Support\Icons\Heroicon::OutlinedUserGroup,
        'separado-web' => \Filament\Support\Icons\Heroicon::OutlinedGlobeAlt,
        'vendido' => \Filament\Support\Icons\Heroicon::OutlinedLockClosed,
        default => \Filament\Support\Icons\Heroicon::OutlinedPlusCircle,
    };

    $precio = (float) ($lote['precioFinal'] ?? $lote['precio'] ?? 0);
    $area = (float) ($lote['area'] ?? 0);
    $precioMetro = $area > 0 ? round($precio / $area) : 0;
    $cliente = trim((string) ($lote['cliente'] ?? ''));
@endphp

@if($modo === 'lista')
    <button type="button" wire:click="seleccionarLote('{{ $lote['id'] }}')" class="lote-tarjeta lote-lista estado-{{ $estado }} {{ $seleccionado ? 'seleccionado' : '' }}">
        <span class="lote-lista-icono">
            <x-filament::icon :icon="$icono" />
        </span>
        <span class="lote-lista-identidad">
            <span class="lote-lista-encabezado">
                <strong>{{ $lote['id'] }}</strong>
                <span class="lote-lista-estado">{{ $lote['estado'] }}</span>
            </span>
            <small>{{ $area }} m² | ${{ number_format($precio, 0, ',', '.') }} USD</small>
            @if($cliente)
                <small class="lote-cliente"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUser" />{{ $cliente }}</small>
            @endif
        </span>
        <span class="lote-lista-metricas">
            <strong>${{ number_format($precioMetro, 0, ',', '.') }}/m²</strong>
            <small>{{ $lote['dimensiones'] ?? '—' }}</small>
        </span>
    </button>
@else
    <button type="button" wire:click="seleccionarLote('{{ $lote['id'] }}')" class="lote-tarjeta lote-mapa estado-{{ $estado }} {{ $seleccionado ? 'seleccionado' : '' }}">
        <span class="lote-cabecera">
            <span class="lote-codigo" title="{{ $lote['id'] }}">{{ $lote['id'] }}</span>
            <x-filament::icon :icon="$icono" class="lote-icono" />
        </span>
        <span class="lote-informacion">
            <strong>{{ $lote['estado'] }}</strong>
            <small>{{ $lote['area'] }} m²</small>
        </span>
    </button>
@endif
