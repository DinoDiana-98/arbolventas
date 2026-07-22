@props(['lote' => null, 'modoEdicion' => false, 'formulario' => []])

@php
    $estadoClase = match ($lote['estado'] ?? null) {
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
@endphp

<aside class="panel-detalle-lote {{ $lote ? 'panel-detalle-con-lote' : 'panel-detalle-vacio' }}">
    <div class="panel-detalle-cabecera">
        <div>
            <p><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack" />DETALLE DEL LOTE</p>
            <h2>{{ $lote['id'] ?? '−' }}</h2>
            <span>{{ $lote['ubicacion'] ?? '-' }}</span>
        </div>
        @if($lote)
            <button type="button" wire:click="cerrarPanel" class="panel-cerrar" aria-label="Cerrar detalle">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" />
            </button>
        @endif
    </div>

    <div class="panel-estado estado-badge-{{ $estadoClase }}">
        {{ $lote['estado'] ?? '-' }}
    </div>

    <div class="panel-detalle-scroll">
        @php
            $datosIdentidad = [
            ['nombre' => 'Código', 'campo' => 'id'],
            ['nombre' => 'CUH', 'campo' => 'cuh'],
            ['nombre' => 'Ubicación', 'campo' => 'ubicacion'],
            ['nombre' => 'Distribución', 'campo' => 'distribucion'],
            ];

            $datosMetricas = [
            ['nombre' => 'Área Terreno', 'campo' => 'area', 'sufijo' => ' m²'],
            ['nombre' => 'BFH BPP', 'valor' => '0.00'],
            ['nombre' => 'Cliente', 'campo' => 'cliente'],
            ['nombre' => 'Derecha', 'campo' => 'derecha', 'sufijo' => ' m'],
            ['nombre' => 'Fondo', 'campo' => 'fondo', 'sufijo' => ' m'],
            ['nombre' => 'Frente', 'campo' => 'frente', 'sufijo' => ' m'],
            ['nombre' => 'Izquierda', 'campo' => 'izquierda', 'sufijo' => ' m'],
            ['nombre' => 'Perímetro', 'campo' => 'perimetro', 'sufijo' => ' m'],
            ['nombre' => 'Precio', 'campo' => 'precio', 'moneda' => true],
            ['nombre' => 'Precio Final', 'campo' => 'precioFinal', 'moneda' => true],
            ['nombre' => 'Precio Final sin Bono', 'campo' => 'precioFinalSinBono', 'moneda' => true],
            ['nombre' => 'T.M.', 'campo' => 'moneda'],
            ];
        @endphp

        @foreach($datosIdentidad as $dato)
            <div class="panel-fila">
                <span>{{ $dato['nombre'] }}:</span>
                @if($modoEdicion && $lote && in_array($dato['campo'] ?? '', ['ubicacion', 'distribucion', 'cliente', 'glosa'], true))
                    <input wire:model="formularioLote.{{ $dato['campo'] }}" />
                @else
                    <strong>
                        @if(isset($dato['valor']))
                            {{ $dato['valor'] }}
                        @elseif($dato['moneda'] ?? false)
                            ${{ number_format((float) ($lote[$dato['campo']] ?? 0), 0, ',', '.') }}
                        @else
                            {{ $lote[$dato['campo'] ?? ''] ?? '-' }}{{ $dato['sufijo'] ?? '' }}
                        @endif
                    </strong>
                @endif
            </div>
        @endforeach

        <div class="panel-metricas">
            @foreach($datosMetricas as $dato)
                <div class="panel-metrica">
                    <span>{{ $dato['nombre'] }}:</span>
                    @if($modoEdicion && $lote && ($dato['campo'] ?? '') === 'cliente')
                        <input wire:model="formularioLote.cliente" />
                    @else
                        <strong>
                            @if(isset($dato['valor']))
                                {{ $dato['valor'] }}
                            @elseif($dato['moneda'] ?? false)
                                ${{ number_format((float) ($lote[$dato['campo']] ?? 0), 0, ',', '.') }}
                            @else
                                {{ $lote[$dato['campo'] ?? ''] ?? '-' }}{{ $dato['sufijo'] ?? '' }}
                            @endif
                        </strong>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="panel-glosa">
            <span>Glosa:</span>
            @if($modoEdicion && $lote)
                <textarea wire:model="formularioLote.glosa" rows="3"></textarea>
            @else
                <strong>{{ $lote['glosa'] ?? '-' }}</strong>
            @endif
        </div>
    </div>

    <div class="panel-acciones">
        @if($lote)
            @if($lote['estado'] === 'Libre')
                <button type="button" wire:click="iniciarVenta" class="accion-venta" style="background: #249b62; color: #fff;">
                    <img src="{{ asset('images/icons/venta-inmobiliaria.png') }}" class="accion-venta-icono" style="width: 26px; height: 26px; object-fit: contain; filter: brightness(0) invert(1);" alt="" aria-hidden="true" />
                    VENTA
                </button>
            @else
                <button type="button" class="accion-venta" disabled><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedLockClosed" /> NO DISPONIBLE</button>
            @endif
            <div>
                <button type="button" wire:click="imprimirContrato" class="accion-secundaria accion-contrato"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPrinter" /> CONTRATO</button>
                @if($modoEdicion)
                    <button type="button" wire:click="guardarEdicion" class="accion-secundaria"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" /> GUARDAR</button>
                @else
                    <button type="button" wire:click="activarEdicion" class="accion-secundaria accion-editar-venta"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" /> EDITAR VENTA</button>
                @endif
            </div>
        @endif
    </div>
</aside>
