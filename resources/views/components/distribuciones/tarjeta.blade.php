@props(['distribucion', 'modo' => 'mapa', 'seleccionado' => false])

@php
    $estado = match ($distribucion['estado']) {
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

    $precio = (float) ($distribucion['precioFinal'] ?? $distribucion['precio'] ?? 0);
    $area = (float) ($distribucion['area'] ?? 0);
    $precioMetro = $area > 0 ? round($precio / $area) : 0;
    $cliente = trim((string) ($distribucion['cliente'] ?? ''));
@endphp

@if($modo === 'lista')
    <button type="button" wire:click="seleccionarDistribucion('{{ $distribucion['id'] }}')" class="distribucion-tarjeta distribucion-lista estado-{{ $estado }} {{ $seleccionado ? 'seleccionado' : '' }}">
        <span class="distribucion-lista-icono">
            <x-filament::icon :icon="$icono" />
        </span>
        <span class="distribucion-lista-identidad">
            <span class="distribucion-lista-encabezado">
                <strong>{{ $distribucion['id'] }}</strong>
                <span class="distribucion-lista-estado">{{ $distribucion['estado'] }}</span>
            </span>
            <small>{{ $area }} m² | ${{ number_format($precio, 0, ',', '.') }} USD</small>
            @if($cliente)
                <small class="distribucion-cliente"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUser" />{{ $cliente }}</small>
            @endif
        </span>
        <span class="distribucion-lista-metricas">
            <strong>${{ number_format($precioMetro, 0, ',', '.') }}/m²</strong>
            <small>{{ $distribucion['dimensiones'] ?? '—' }}</small>
        </span>
    </button>
@else
    <button type="button" wire:click="seleccionarDistribucion('{{ $distribucion['id'] }}')" class="distribucion-tarjeta distribucion-mapa estado-{{ $estado }} {{ $seleccionado ? 'seleccionado' : '' }}">
        <span class="distribucion-cabecera">
            <span class="distribucion-codigo" title="{{ $distribucion['id'] }}">{{ $distribucion['id'] }}</span>
            <x-filament::icon :icon="$icono" class="distribucion-icono" />
        </span>
        <span class="distribucion-informacion">
            <strong>{{ $distribucion['estado'] }}</strong>
            <small>{{ $distribucion['area'] }} m²</small>
        </span>
    </button>
@endif
