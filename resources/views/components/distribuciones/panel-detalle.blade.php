@props(['distribucion' => null, 'modoEdicion' => false, 'formulario' => []])

@php
    $estadoClase = match ($distribucion['estado'] ?? null) {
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

<aside class="panel-detalle-distribucion {{ $distribucion ? 'panel-detalle-con-distribucion' : 'panel-detalle-vacio' }}">
    <div class="panel-detalle-cabecera">
        <div>
            <p><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack" />DETALLE DEL DISTRIBUCIÓN</p>
            <h2>{{ $distribucion['id'] ?? '−' }}</h2>
            <span>{{ $distribucion['ubicacion'] ?? '-' }}</span>
        </div>
        @if($distribucion)
            <button type="button" wire:click="cerrarPanel" class="panel-cerrar" aria-label="Cerrar detalle">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" />
            </button>
        @endif
    </div>

    <div class="panel-estado estado-badge-{{ $estadoClase }}">
        {{ $distribucion['estado'] ?? '-' }}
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

        @if($this->muestraDatosDeCliente)
            @php($clienteDelDistribucion = $this->clienteDelDistribucionSeleccionado)
            <section class="panel-datos-cliente">
                <h3>DATOS DEL CLIENTE</h3>
                <div class="panel-metricas">
                    <div class="panel-metrica">
                        <span>DNI:</span>
                        @if($modoEdicion)
                            <input wire:model="formularioDistribucion.cliente_documento" placeholder="DNI o documento" />
                        @else
                            <strong>{{ filled($clienteDelDistribucion['documento'] ?? null) ? $clienteDelDistribucion['documento'] : 'No registrado' }}</strong>
                        @endif
                    </div>
                    <div class="panel-metrica">
                        <span>Nombre completo:</span>
                        @if($modoEdicion)
                            <input wire:model="formularioDistribucion.cliente" placeholder="Nombre completo" />
                        @else
                            <strong>{{ filled($clienteDelDistribucion['nombre'] ?? null) ? $clienteDelDistribucion['nombre'] : 'No registrado' }}</strong>
                        @endif
                    </div>
                    <div class="panel-metrica">
                        <span>Teléfono:</span>
                        <strong>{{ filled($clienteDelDistribucion['telefono'] ?? null) ? $clienteDelDistribucion['telefono'] : '-' }}</strong>
                    </div>
                    <div class="panel-metrica">
                        <span>Correo:</span>
                        <strong>{{ filled($clienteDelDistribucion['correo'] ?? null) ? $clienteDelDistribucion['correo'] : '-' }}</strong>
                    </div>
                </div>
            </section>
        @endif

        @foreach($datosIdentidad as $dato)
            <div class="panel-fila">
                <span>{{ $dato['nombre'] }}:</span>
                @if($modoEdicion && $distribucion && in_array($dato['campo'] ?? '', ['ubicacion', 'distribucion', 'cliente', 'glosa'], true))
                    <input wire:model="formularioDistribucion.{{ $dato['campo'] }}" />
                @else
                    <strong>
                        @if(isset($dato['valor']))
                            {{ $dato['valor'] }}
                        @elseif($dato['moneda'] ?? false)
                            ${{ number_format((float) ($distribucion[$dato['campo']] ?? 0), 0, ',', '.') }}
                        @else
                            {{ $distribucion[$dato['campo'] ?? ''] ?? '-' }}{{ $dato['sufijo'] ?? '' }}
                        @endif
                    </strong>
                @endif
            </div>
        @endforeach

        <div class="panel-metricas">
            @foreach($datosMetricas as $dato)
                <div class="panel-metrica">
                    <span>{{ $dato['nombre'] }}:</span>
                    @if($modoEdicion && $distribucion && ($dato['campo'] ?? '') === 'cliente')
                        <input wire:model="formularioDistribucion.cliente" />
                    @else
                        <strong>
                            @if(isset($dato['valor']))
                                {{ $dato['valor'] }}
                            @elseif($dato['moneda'] ?? false)
                                ${{ number_format((float) ($distribucion[$dato['campo']] ?? 0), 0, ',', '.') }}
                            @else
                                {{ $distribucion[$dato['campo'] ?? ''] ?? '-' }}{{ $dato['sufijo'] ?? '' }}
                            @endif
                        </strong>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="panel-glosa">
            <span>Glosa:</span>
            @if($modoEdicion && $distribucion)
                <textarea wire:model="formularioDistribucion.glosa" rows="3"></textarea>
            @else
                <strong>{{ $distribucion['glosa'] ?? '-' }}</strong>
            @endif
        </div>

        @error('formularioDistribucion.glosa') <p class="panel-error">{{ $message }}</p> @enderror

        @if(false)
            <div class="panel-cambio-estado">
                <div class="panel-motivo-estado">
                    <span>Motivo <em>*</em></span>
                    <textarea wire:model="motivoEstado" rows="3" placeholder="Describe el motivo que se guardará en la glosa."></textarea>
                </div>
                @error('motivoEstado') <p class="panel-error">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>

    <div class="panel-acciones">
        @if($distribucion)
            @if(!$modoEdicion && $this->puedeIniciarVenta)
                <button type="button" wire:click="abrirVenta" class="accion-venta">
                    <img src="{{ asset('images/icons/venta-inmobiliaria.png') }}" class="accion-venta-icono" alt="" aria-hidden="true" /> VENTA
                </button>
            @endif
            @if($modoEdicion && $this->estadosDisponibles !== [])
                <div class="panel-estado-selector">
                    <span>CAMBIAR ESTADO</span>
                    <div class="panel-estados-opciones" role="group" aria-label="Cambiar estado del distribucion">
                        <button type="button" wire:click="$set('estadoDestino', '')" class="{{ blank($this->estadoDestino) ? 'activo' : '' }}" aria-pressed="{{ blank($this->estadoDestino) ? 'true' : 'false' }}">Mantener estado actual</button>
                        @foreach($this->estadosDisponibles as $estado)
                            <button type="button" wire:click="$set('estadoDestino', '{{ $estado->value }}')" class="{{ $this->estadoDestino === $estado->value ? 'activo' : '' }}" aria-pressed="{{ $this->estadoDestino === $estado->value ? 'true' : 'false' }}">{{ $estado->value }}</button>
                        @endforeach
                    </div>
                </div>
                @error('estadoDestino') <p class="panel-error">{{ $message }}</p> @enderror
            @elseif(!$modoEdicion && !$this->puedeIniciarVenta && $this->estadosDisponibles === [])
                <button type="button" class="accion-venta" disabled><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedLockClosed" /> SIN CAMBIOS DISPONIBLES</button>
            @endif
            <div>
                @if($modoEdicion)
                    <button type="button" wire:click="cerrarEdicion" class="accion-secundaria accion-cerrar-edicion"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" /> CERRAR</button>
                    <button type="button" wire:click="guardarEdicion" class="accion-secundaria"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck" /> GUARDAR</button>
                @else
                    {{-- En el escritorio C# el contrato era una salida de venta. Antes de vender se entrega comprobante. --}}
                    <a href="{{ $this->documentoUrl }}" target="_blank" rel="noopener" class="accion-secundaria accion-contrato">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPrinter" />
                        {{ $this->puedeImprimirContrato ? 'CONTRATO' : 'COMPROBANTE' }}
                    </a>
                    @if(($distribucion['estado'] ?? '') === 'Entregado')
                        <button type="button" class="accion-secundaria accion-editar-venta" disabled title="La venta de una distribución entregado no se puede editar"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedLockClosed" /> EDITAR VENTA</button>
                    @elseif(($distribucion['estado'] ?? '') === 'Vendido')
                        <button type="button" wire:click="editarVenta" class="accion-secundaria accion-editar-venta"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" /> EDITAR VENTA</button>
                    @elseif(($distribucion['estado'] ?? '') === 'Libre')
                        <button type="button" wire:click="activarEdicion" class="accion-secundaria accion-editar-venta"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" /> EDITAR ESTADO</button>
                    @else
                        <button type="button" wire:click="activarEdicion" class="accion-secundaria accion-editar-venta"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPencilSquare" /> EDITAR VENTA</button>
                    @endif
                @endif
            </div>
        @endif
    </div>
    @if($this->modalVentaAbierto && $distribucion)
        <div class="modal-venta-arbol" role="dialog" aria-modal="true" aria-labelledby="registrar-venta-distribucion">
            <form wire:submit="registrarVenta" class="modal-venta-arbol-contenido">
                <div class="modal-venta-arbol-cabecera">
                    <div>
                        <p>PROCESO DE VENTA</p>
                        <h3 id="registrar-venta-distribucion">Registrar venta · {{ $distribucion['id'] }}</h3>
                    </div>
                    <button type="button" wire:click="cerrarVenta" aria-label="Cerrar proceso de venta"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" /></button>
                </div>
                <div class="venta-arbol-resumen">Precio final: <strong>${{ number_format((float) ($distribucion['precioFinal'] ?? 0), 2) }} {{ $distribucion['moneda'] ?? 'USD' }}</strong></div>
                <div class="venta-arbol-campos">
                    <label><span>DNI o documento *</span><input wire:model="formularioVenta.documento" /></label>
                    <label><span>Nombre completo *</span><input wire:model="formularioVenta.cliente" /></label>
                    <label><span>Forma de pago *</span><select wire:model.live="formularioVenta.tipo_pago"><option value="contado">Contado</option><option value="financiado">Financiado</option></select></label>
                    <label><span>Monto inicial *</span><input wire:model="formularioVenta.monto_inicial" type="number" min="0" step="0.01" /></label>
                    @if(($formularioVenta['tipo_pago'] ?? 'contado') === 'financiado')
                        <label><span>Número de cuotas *</span><input wire:model="formularioVenta.numero_cuotas" type="number" min="1" max="360" /></label>
                        <label><span>Tasa anual (%) *</span><input wire:model="formularioVenta.tasa_anual" type="number" min="0" max="100" step="0.01" /></label>
                        <label><span>Gastos administrativos</span><input wire:model="formularioVenta.gastos_administrativos" type="number" min="0" step="0.01" /></label>
                    @endif
                    <label class="venta-arbol-campo-ancho"><span>Glosa</span><textarea wire:model="formularioVenta.glosa" rows="3"></textarea></label>
                </div>
                @error('formularioVenta') <p class="panel-error">{{ $message }}</p> @enderror
                @error('formularioVenta.cliente') <p class="panel-error">{{ $message }}</p> @enderror
                @error('formularioVenta.documento') <p class="panel-error">{{ $message }}</p> @enderror
                @error('formularioVenta.monto_inicial') <p class="panel-error">{{ $message }}</p> @enderror
                <div class="modal-venta-arbol-acciones">
                    <button type="button" wire:click="cerrarVenta">CANCELAR</button>
                    <button type="submit">REGISTRAR VENTA</button>
                </div>
            </form>
        </div>
    @endif
    @if($this->confirmacionCambioEstadoAbierta && $distribucion)
        <div class="modal-cambio-estado" role="dialog" aria-modal="true" aria-labelledby="confirmar-cambio-estado">
            <div class="modal-cambio-estado-contenido">
                <p>CONFIRMAR CAMBIO</p>
                <h3 id="confirmar-cambio-estado">¿Actualizar el estado del distribucion?</h3>
                <div class="modal-cambio-estado-resumen">
                    <span>{{ $distribucion['estado'] }}</span>
                    <b>→</b>
                    <strong>{{ $this->estadoDestino }}</strong>
                </div>
                <small>El cambio se aplicará al confirmar.</small>
                <div class="modal-cambio-estado-acciones">
                    <button type="button" wire:click="cancelarCambioEstado">CANCELAR</button>
                    <button type="button" wire:click="confirmarCambioEstado">CONFIRMAR</button>
                </div>
            </div>
        </div>
    @endif
</aside>
