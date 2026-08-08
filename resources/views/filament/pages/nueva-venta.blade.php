<x-filament-panels::page>
    <style>
        .fi-page-header:has(+ .fi-page-content .venta-app),
        .fi-breadcrumbs:has(+ .fi-page-content .venta-app) { display: none !important; }
    </style>

    <div class="venta-app" wire:loading.class="venta-app-cargando">
        <header class="venta-encabezado">
            <button type="button" wire:click="regresarAlArbol" class="venta-volver" aria-label="Volver al Árbol de Ventas">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft" />
            </button>
            <div>
                <p>{{ $modoEdicionVenta ? 'Edición de la venta registrada' : 'Venta de la distribución seleccionada' }}</p>
                <h1>{{ $paso === 1 ? ($modoEdicionVenta ? 'Ficha de Edición - Venta' : 'Ficha de Registro - Venta') : 'Configuración de Cuotas' }}</h1>
            </div>
            <div class="venta-pasos" aria-label="Progreso de la venta">
                <span class="{{ $paso === 1 ? 'activo' : '' }}">1. Registro</span>
                <span class="{{ $paso === 2 ? 'activo' : '' }}">2. Financiamiento</span>
            </div>
        </header>

        @if(!$this->distribucionSeleccionado)
            <section class="venta-tarjeta venta-selector-inicial">
                <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" /><div><h2>Buscar distribución disponible</h2><p>Consulta por código o cliente. También puedes iniciar desde el Árbol de Ventas.</p></div></div>
                <label><span>Buscar distribución</span><input wire:model.live.debounce.300ms="busquedaDistribucion" class="venta-input" placeholder="Ej.: A101 o nombre del cliente..." /></label>
                <div class="venta-resultados venta-resultados-distribuciones" aria-live="polite">
                    @forelse($this->distribucionesEncontrados as $opcion)
                        <button type="button" wire:click="seleccionarDistribucion('{{ $opcion['id'] }}')" class="venta-cliente-opcion">
                            <span><strong>{{ $opcion['id'] }} · {{ $opcion['ubicacion'] }}</strong><small>{{ $opcion['distribucion'] }} · {{ $opcion['moneda'] }} {{ number_format($opcion['precioFinal'], 2) }}</small></span>
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightCircle" />
                        </button>
                    @empty
                        <p class="venta-sin-resultados">No hay distribuciones disponibles con esa búsqueda.</p>
                    @endforelse
                </div>
                @error('distribucionId')<small class="venta-error">{{ $message }}</small>@enderror
            </section>
        @elseif($paso === 1)
            <div class="venta-disposicion">
                <main class="venta-formulario">
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBuildingOffice2" /><div><h2>Datos de distribución</h2><p>Información de la distribución seleccionada desde el Árbol de Ventas.</p></div></div>
                        <div class="venta-datos-distribucion">
                            <div><span>ID distribución</span><strong>{{ $this->distribucionSeleccionado['id'] }}</strong></div>
                            <div><span>CUH</span><strong>{{ $this->distribucionSeleccionado['cuh'] }}</strong></div>
                            <div><span>Proyecto</span><strong>{{ $this->distribucionSeleccionado['proyecto'] }}</strong></div>
                            <div class="venta-dato-distribucion-ancho"><span>Distribución seleccionada</span><strong>{{ $this->distribucionSeleccionado['distribucion'] }}</strong></div>
                            <div><span>Ubicación</span><strong>{{ $this->distribucionSeleccionado['ubicacion'] }}</strong></div>
                            <div><span>Estado</span><strong>{{ $this->distribucionSeleccionado['estado'] }}</strong></div>
                        </div>
                        <div class="venta-metricas">
                            <div><span>Área total</span><strong>{{ $this->distribucionSeleccionado['area'] }} m²</strong></div>
                            <div><span>Costo m²</span><strong>{{ $this->distribucionSeleccionado['moneda'] }} {{ number_format($this->distribucionSeleccionado['precioFinal'] / $this->distribucionSeleccionado['area'], 2) }}</strong></div>
                            <div><span>Precio base</span><strong>{{ $this->distribucionSeleccionado['moneda'] }} {{ number_format($this->distribucionSeleccionado['precioFinal'], 2) }}</strong></div>
                            <div><span>Precio de venta</span><strong class="venta-naranja">{{ $this->distribucionSeleccionado['moneda'] }} {{ number_format($this->importeVenta, 2) }}</strong></div>
                        </div>
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserCircle" /><div><h2>Vendedor responsable</h2><p>Asignación comercial de la operación.</p></div></div>
                        <label class="venta-selector-vendedor">
                            <span>Buscar vendedor por DNI o nombre</span>
                            <div class="venta-busqueda-cliente">
                                <input wire:model.live.debounce.300ms="busquedaVendedor" wire:keydown.enter.prevent="buscarVendedor" class="venta-input" placeholder="DNI o nombre completo" />
                                <x-filament::button type="button" wire:click="buscarVendedor" :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="venta-boton-buscar">Buscar</x-filament::button>
                            </div>
                            @error('busquedaVendedor')<small class="venta-error">{{ $message }}</small>@enderror
                        </label>
                        @if(filled($busquedaVendedor))
                            <div class="venta-resultados venta-resultados-clientes venta-resultados-busqueda">
                                @forelse($this->vendedoresEncontrados as $opcion)
                                    <button type="button" wire:click="seleccionarVendedor('{{ $opcion['documento'] }}')" class="venta-cliente-opcion {{ $vendedorDocumento === $opcion['documento'] ? 'seleccionado' : '' }}">
                                        <span><strong>{{ $opcion['nombre'] }}</strong><small>{{ $opcion['documento'] }}</small></span>
                                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" />
                                    </button>
                                @empty
                                    <p class="venta-sin-resultados">No se encontraron vendedores con esa búsqueda.</p>
                                @endforelse
                            </div>
                        @endif
                        @if(filled($vendedorDocumento))
                            <div class="venta-seleccion-resumen"><span>Vendedor seleccionado</span><strong>{{ $vendedor }} · {{ $vendedorDocumento }}</strong></div>
                        @endif
                        @error('vendedorDocumento')<small class="venta-error">{{ $message }}</small>@enderror
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-encabezado"><div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUsers" /><div><h2>Información del cliente</h2><p>Busca y selecciona al cliente de la operación.</p></div></div></div>
                        <div class="venta-rejilla venta-rejilla-2">
                            <label><span>Buscar cliente por DNI o nombre</span><div class="venta-busqueda-cliente"><input wire:model.live.debounce.300ms="busquedaCliente" class="venta-input" placeholder="DNI o nombre completo" /><x-filament::button type="button" wire:click="buscarCliente" :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="venta-boton-buscar">Buscar</x-filament::button></div>@error('busquedaCliente')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label><span>Cliente principal seleccionado</span><input wire:model="cliente" class="venta-input venta-input-lectura" readonly placeholder="Busca un cliente para seleccionarlo" />@error('cliente')<small class="venta-error">{{ $message }}</small>@enderror</label>
                        </div>
                        <div class="venta-cliente-acciones"><span>¿No encuentras al cliente?</span><button type="button" wire:click="abrirModalCliente" class="venta-enlace-accion"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserPlus" />Crear cliente</button></div>
                        @if(filled($busquedaCliente))
                        <div class="venta-resultados venta-resultados-clientes" aria-live="polite">
                            @forelse($this->clientesEncontrados as $opcion)
                                <button type="button" wire:click="seleccionarCliente('{{ $opcion['documento'] }}')" class="venta-cliente-opcion {{ $clienteDocumento === $opcion['documento'] ? 'seleccionado' : '' }}">
                                    <span><strong>{{ $opcion['nombre'] }}</strong><small>{{ $opcion['documento'] }} · {{ $opcion['telefono'] }}</small></span>
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" />
                                </button>
                            @empty
                                <p class="venta-sin-resultados">No se encontraron clientes con esa búsqueda.</p>
                            @endforelse
                        </div>
                        @endif
                        <div class="venta-rejilla venta-rejilla-3 mt-4">
                            <label><span>Documento</span><input wire:model="clienteDocumento" class="venta-input venta-input-lectura" readonly /></label>
                            <label><span>Teléfono</span><input wire:model="telefono" class="venta-input" /></label>
                            <label><span>Correo</span><input wire:model="correo" type="email" class="venta-input" /></label>
                        </div>
                        <div class="venta-titulares">
                            <div class="venta-titulares-accion">
                                <label>
                                    <span>Buscar y agregar titular secundario por DNI o nombre</span>
                                    <div class="venta-busqueda-cliente">
                                        <input wire:model.live.debounce.300ms="busquedaTitular" wire:keydown.enter.prevent="buscarTitular" class="venta-input" placeholder="DNI o nombre completo" />
                                        <x-filament::button type="button" wire:click="buscarTitular" :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" class="venta-boton-buscar">Buscar</x-filament::button>
                                    </div>
                                    @error('busquedaTitular')<small class="venta-error">{{ $message }}</small>@enderror
                                </label>
                            </div>
                            @if(filled($busquedaTitular))
                                <div class="venta-resultados venta-resultados-clientes venta-resultados-busqueda">
                                    @forelse($this->titularesEncontrados as $opcion)
                                        <button type="button" wire:click="seleccionarTitular('{{ $opcion['documento'] }}')" class="venta-cliente-opcion {{ $documentoTitular === $opcion['documento'] ? 'seleccionado' : '' }}">
                                            <span><strong>{{ $opcion['nombre'] }}</strong><small>{{ $opcion['documento'] }} · {{ $opcion['telefono'] }}</small></span>
                                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" />
                                        </button>
                                    @empty
                                        <p class="venta-sin-resultados">No se encontraron clientes con esa búsqueda.</p>
                                    @endforelse
                                </div>
                            @endif
                            @error('documentoTitular')<small class="venta-error">{{ $message }}</small>@enderror
                            <div class="venta-tabla-contenedor"><table class="venta-tabla"><thead><tr><th>Documento</th><th>Cliente</th><th>Teléfono</th><th></th></tr></thead><tbody>@forelse($titulares as $titular)<tr><td>{{ $titular['documento'] }}</td><td>{{ $titular['nombre'] }}</td><td>{{ $titular['telefono'] }}</td><td><button type="button" wire:click="quitarTitular('{{ $titular['documento'] }}')" class="venta-quitar" aria-label="Quitar titular"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedTrash" /></button></td></tr>@empty<tr><td colspan="4" class="venta-tabla-vacia">Sin titulares secundarios.</td></tr>@endforelse</tbody></table></div>
                        </div>
                        <div class="venta-rejilla venta-rejilla-2 venta-rejilla-final">
                            <label>
                                <span>Situación</span>
                                <select wire:model="situacion" class="venta-input"><option>Único propietario</option><option>Copropiedad</option><option>Persona jurídica</option></select>
                            </label>
                            <label>
                                <span>Glosa / observaciones</span>
                                <input wire:model="glosa" class="venta-input" placeholder="Notas adicionales de la venta" />
                            </label>
                        </div>
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedReceiptPercent" /><div>
                                <h2>Datos de venta y pago</h2><p>Condiciones que se registrarán con la operación.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-3"><label>
                            <span>Fecha de venta</span><input wire:model="fechaVenta" type="date" class="venta-input" /></label>
                            <label>
                                <span>Tipo de contrato</span><input value="Contrato" class="venta-input venta-input-lectura" readonly /></label><label><span>Forma de pago</span>
                                    @if($this->puedeFinanciar)<select wire:model.live="tipoPago" class="venta-input"><option value="financiado">Financiado</option><option value="contado">Contado</option></select>@else<input value="Contado" class="venta-input venta-input-lectura" readonly />@endif</label><label>
                                        <span>Tipo de pago</span>@if($this->puedeFinanciar)<select wire:model="medioPago" class="venta-input"><option>Efectivo</option><option>Transferencia</option><option>Cheque</option></select>@else<input value="Total acumulado" class="venta-input venta-input-lectura" readonly />@endif</label><label><span>Medio de compra</span><select wire:model="medioCompra" class="venta-input"><option>Lead</option><option>Facebook</option><option>Instagram</option><option>Referido</option><option>Otro</option></select></label><label><span>Descuento (%)</span><input wire:model.live="descuento" type="number" min="0" max="100" step="0.01" class="venta-input" /></label><label><span>Moneda</span><select class="venta-input venta-input-lectura" disabled aria-label="Moneda definida por la distribución"><option>{{ $moneda === 'PEN' ? 'Soles (PEN)' : 'Dólares (USD)' }}</option></select></label><label><span>Tipo de cambio</span><input value="{{ number_format($tipoCambio, 3) }}" type="text" class="venta-input venta-input-lectura" readonly aria-label="Tipo de cambio informativo" /></label></div>
                    </section>

                    <div class="venta-acciones-pie"><x-filament::button wire:click="regresarAlArbol" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark">Cancelar proceso</x-filament::button><x-filament::button wire:click="avanzar" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRight">Continuar al paso 2</x-filament::button></div>
                </main>
                <x-ventas.resumen-operacion :distribucion="$this->distribucionSeleccionado" :cliente="$cliente" :vendedor="$vendedor" :descuento="$descuento" :importe-descuento="$this->importeDescuento" :importe="$this->importeVenta" :tipo-pago="$tipoPago" :monto-inicial="$montoInicial" :saldo="$this->saldoFinanciar" :numero-cuotas="$numeroCuotas" :tasa-anual="$tasaAnual" :tasa-mensual="$this->tasaMensual" :gastos-administrativos="$gastosAdministrativos" :amortizacion="$this->totalAmortizacion" :intereses="$this->totalIntereses" :total-cuotas="$this->totalFinanciado" :total-operacion="$this->totalOperacion" />
            </div>
        @else
            <div class="venta-disposicion">
                <main class="venta-formulario">
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentCurrencyDollar" /><div><h2>Resumen de la operación</h2><p>Verifica el importe antes de generar el cronograma.</p></div></div>
                        <div class="venta-metricas venta-metricas-cuatro"><div><span>Distribución</span><strong>{{ $this->distribucionSeleccionado['id'] }}</strong></div><div><span>Cliente</span><strong>{{ $cliente }}</strong></div><div><span>Monto inicial</span><strong>{{ $moneda }} {{ number_format($montoInicial, 2) }}</strong></div><div><span>Saldo a financiar</span><strong class="venta-naranja">{{ $moneda }} {{ number_format($this->saldoFinanciar, 2) }}</strong></div></div>
                    </section>
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCalculator" /><div><h2>Configuración de cuotas</h2><p>El cálculo se realiza en PHP mediante el caso de uso de financiamiento.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-3 venta-rejilla-cuotas"><label><span>Forma de pago</span><input value="{{ $tipoPago === 'contado' ? 'Contado' : 'Financiado' }}" class="venta-input venta-input-lectura" readonly aria-label="Forma de pago elegida en el paso anterior" /></label><label><span>Monto inicial</span><div class="venta-monto-input"><span>{{ $moneda }}</span><input wire:model.live="montoInicial" type="text" inputmode="decimal" oninput="this.value = this.value.replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1')" @disabled($tipoPago === 'contado') aria-label="Monto inicial en {{ $moneda }}" class="venta-input" /></div></label>@if($tipoPago === 'financiado')<label><span>Tasa efectiva anual (%)</span><input wire:model.live="tasaAnual" type="number" min="0" max="100" step="0.1" class="venta-input" /></label><label><span>Número de cuotas</span><input wire:model.live="numeroCuotas" type="text" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')" class="venta-input" placeholder="Ingresa la cantidad" /></label><label><span>Gastos administrativos</span><div class="venta-monto-input"><span>{{ $moneda }}</span><input wire:model.live="gastosAdministrativos" type="text" inputmode="decimal" oninput="this.value = this.value.replace(/[^\d.]/g, '').replace(/(\..*)\./g, '$1')" aria-label="Gastos administrativos en {{ $moneda }}" class="venta-input" /></div></label>@endif</div>
                        @if($tipoPago === 'financiado')<div class="venta-recalcular-cuotas"><x-filament::button wire:click="calcularCuotas" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">Generar / recalcular cuotas</x-filament::button></div>@endif
                    </section>
                    @if($tipoPago === 'financiado')<section class="venta-tarjeta venta-cronograma"><div class="venta-seccion-encabezado"><div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays" /><div><h2>Cronograma de cuotas</h2><p>Modifica la fecha o el importe de cada cuota y vuelve a calcular.</p></div></div><span class="venta-insignia">{{ count($cuotas) }} cuotas</span></div><x-ventas.tabla-cuotas :cuotas="$cuotas" :moneda="$moneda" editable />@if($cronogramaEnEdicion)<div class="venta-cronograma-acciones"><x-filament::button wire:click="guardarYCalcularCuotas" color="success" :icon="\Filament\Support\Icons\Heroicon::OutlinedCalculator">Guardar y calcular</x-filament::button></div>@endif @error('cuotas')<p class="venta-error">{{ $message }}</p>@enderror</section>@endif
                    <div class="venta-acciones-pie"><x-filament::button wire:click="regresar" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft">Regresar</x-filament::button><x-filament::button wire:click="finalizarVenta" color="success" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle">{{ $modoEdicionVenta ? 'Guardar venta' : 'Registrar venta' }}</x-filament::button></div>
                    @error('distribucionId')<p class="venta-error">{{ $message }}</p>@enderror
                </main>
                <x-ventas.resumen-operacion :distribucion="$this->distribucionSeleccionado" :cliente="$cliente" :vendedor="$vendedor" :descuento="$descuento" :importe-descuento="$this->importeDescuento" :importe="$this->importeVenta" :tipo-pago="$tipoPago" :monto-inicial="$montoInicial" :saldo="$this->saldoFinanciar" :numero-cuotas="$numeroCuotas" :tasa-anual="$tasaAnual" :tasa-mensual="$this->tasaMensual" :gastos-administrativos="$gastosAdministrativos" :amortizacion="$this->totalAmortizacion" :intereses="$this->totalIntereses" :total-cuotas="$this->totalFinanciado" :total-operacion="$this->totalOperacion" />
            </div>
        @endif
    </div>

    @if($modalClienteAbierto)
        <div class="venta-modal-fondo" role="dialog" aria-modal="true" aria-labelledby="titulo-nuevo-cliente">
            @php $esPersonaJuridica = ($nuevoCliente['tipo_persona'] ?? 'Natural') === 'Jurídica'; $documentoEsNumerico = in_array($nuevoCliente['tipo_documento'] ?? 'DNI', ['DNI', 'RUC'], true); $longitudDocumento = ($nuevoCliente['tipo_documento'] ?? 'DNI') === 'DNI' ? 8 : (($nuevoCliente['tipo_documento'] ?? 'DNI') === 'RUC' ? 11 : 30); @endphp
            <form wire:submit="guardarNuevoCliente" class="venta-modal cliente-modal" data-tipo-persona="{{ $nuevoCliente['tipo_persona'] ?? 'Natural' }}">
                <div class="cliente-modal-cabecera">
                    <div><h2 id="titulo-nuevo-cliente">Registrar cliente</h2></div>
                    <button type="button" wire:click="cerrarModalCliente" class="cliente-modal-cerrar" aria-label="Cerrar"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" /></button>
                </div>

                @if($errors->has('nuevoCliente.*'))
                    <div class="cliente-modal-errores mensaje-modal-dinamico" role="alert" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationCircle" />
                        <div><strong>Completa los campos obligatorios.</strong><ul>@foreach($errors->get('nuevoCliente.*') as $mensajes)@foreach($mensajes as $mensaje)<li>{{ $mensaje }}</li>@endforeach@endforeach</ul></div>
                    </div>
                @endif

                <div class="cliente-acordeon">
                    <details wire:key="cliente-seccion-datos" class="cliente-seccion" x-data="{ abierto: $wire.entangle('seccionDatosClienteAbierta') }" x-bind:open="abierto" @toggle="abierto = $event.target.open">
                        <summary><span><strong>1. Datos del cliente</strong><small>Documento e información personal o empresarial</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Tipo de persona</span><select wire:model.live="nuevoCliente.tipo_persona" class="venta-input"><option value="Natural">Natural</option><option value="Jurídica">Jurídica</option></select></label>
                            <label><span>Tipo documento</span><select wire:model.live="nuevoCliente.tipo_documento" class="venta-input">@if($esPersonaJuridica)<option value="RUC">RUC</option>@else<option value="DNI">DNI</option><option value="Pasaporte">PASAPORTE</option><option value="CE">CARNET DE EXTRANJERÍA</option>@endif</select></label>
                            <label><span>Nro. documento</span><input wire:model="nuevoCliente.documento" class="venta-input" inputmode="{{ $documentoEsNumerico ? 'numeric' : 'text' }}" @if($documentoEsNumerico) oninput="this.value = this.value.replace(/\D/g, '')" @endif maxlength="{{ $longitudDocumento }}" placeholder="{{ $esPersonaJuridica ? '11 dígitos' : (($nuevoCliente['tipo_documento'] ?? 'DNI') === 'DNI' ? '8 dígitos' : 'Número de documento') }}" />@error('nuevoCliente.documento')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            @if($esPersonaJuridica)
                                <label><span>Estado contribuyente</span><select wire:model="nuevoCliente.estado_contribuyente" class="venta-input"><option value="">Seleccionar</option><option>ACTIVO</option><option>SUSPENSIÓN TEMPORAL</option><option>BAJA DEFINITIVA</option></select></label>
                                <label><span>Condición</span><select wire:model="nuevoCliente.condicion" class="venta-input"><option value="">Seleccionar</option><option>HABIDO</option><option>NO HABIDO</option><option>PENDIENTE</option></select></label>
                                <label class="cliente-formulario-ancho"><span>Razón social</span><input wire:model="nuevoCliente.razon_social" class="venta-input" placeholder="Nombre legal de la empresa" />@error('nuevoCliente.razon_social')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            @else
                                <label><span>Apellido paterno</span><input wire:model="nuevoCliente.apellido_paterno" class="venta-input" /></label>
                                <label><span>Apellido materno</span><input wire:model="nuevoCliente.apellido_materno" class="venta-input" /></label>
                                <label><span>Nombres</span><input wire:model="nuevoCliente.nombres" class="venta-input" />@error('nuevoCliente.nombres')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                                <div class="cliente-datos-personales">
                                    <label><span>Estado civil</span><select wire:model="nuevoCliente.estado_civil" class="venta-input"><option>SOLTERO(A)</option><option>CASADO(A)</option><option>CONVIVIENTE</option><option>DIVORCIADO(A)</option><option>VIUDO(A)</option></select>@error('nuevoCliente.estado_civil')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                                    <label><span>Nacionalidad</span><select wire:model="nuevoCliente.nacionalidad" class="venta-input"><option value="">Seleccione nacionalidad</option>@foreach($this->nacionalidades as $region => $nacionalidades)<optgroup label="{{ $region }}">@foreach($nacionalidades as $nacionalidad)<option value="{{ $nacionalidad }}">{{ $nacionalidad }}</option>@endforeach</optgroup>@endforeach</select>@error('nuevoCliente.nacionalidad')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                                    <label><span>Número de hijos</span><input wire:model="nuevoCliente.numero_hijos" type="text" inputmode="numeric" min="0" max="30" oninput="this.value = this.value.replace(/\D/g, '')" class="venta-input" /></label>
                                    <label><span>Fecha de nacimiento</span><input wire:model="nuevoCliente.fecha_nacimiento" type="date" class="venta-input" />@error('nuevoCliente.fecha_nacimiento')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                                </div>
                            @endif
                        </div>
                    </details>

                    <details wire:key="cliente-seccion-contacto" class="cliente-seccion" x-data="{ abierto: $wire.entangle('seccionContactoAbierta') }" x-bind:open="abierto" @toggle="abierto = $event.target.open">
                        <summary><span><strong>2. Contacto y ubicación</strong><small>Medios de contacto y domicilio</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Departamento</span><select wire:model.live="nuevoCliente.ubigeo_departamento" class="venta-input"><option value="">Seleccione departamento</option>@foreach($this->departamentosPeru as $departamento)<option value="{{ $departamento['codigo'] }}">{{ $departamento['nombre'] }}</option>@endforeach</select>@error('nuevoCliente.departamento')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label><span>Provincia</span><select wire:model.live="nuevoCliente.ubigeo_provincia" class="venta-input" @disabled(empty($nuevoCliente['ubigeo_departamento']))><option value="">Seleccione provincia</option>@foreach($this->provinciasPeru as $provincia)<option value="{{ $provincia['codigo'] }}">{{ $provincia['nombre'] }}</option>@endforeach</select>@error('nuevoCliente.provincia')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label><span>Distrito</span><select wire:model.live="nuevoCliente.ubigeo_distrito" class="venta-input" @disabled(empty($nuevoCliente['ubigeo_provincia']))><option value="">Seleccione distrito</option>@foreach($this->distritosPeru as $distrito)<option value="{{ $distrito['codigo'] }}">{{ $distrito['nombre'] }}</option>@endforeach</select>@error('nuevoCliente.distrito')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label><span>Celular</span><input wire:model="nuevoCliente.celular" inputmode="numeric" oninput="this.value = this.value.replace(/\D/g, '')" maxlength="30" class="venta-input" placeholder="Ej.: 999999999" />@error('nuevoCliente.celular')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label><span>Correo</span><input wire:model="nuevoCliente.correo" type="email" class="venta-input" />@error('nuevoCliente.correo')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label class="cliente-formulario-ancho"><span>Dirección</span><textarea wire:model="nuevoCliente.direccion" class="venta-input cliente-textarea"></textarea>@error('nuevoCliente.direccion')<small class="venta-error mensaje-modal-dinamico" x-data x-init="$el.classList.add('mensaje-modal-visible'); setTimeout(() => $el.classList.add('mensaje-modal-oculto'), 2700); setTimeout(() => $el.remove(), 3000)">{{ $message }}</small>@enderror</label>
                            <label class="cliente-formulario-ancho"><span>Referencia</span><input wire:model="nuevoCliente.referencia" class="venta-input" /></label>
                        </div>
                    </details>

                    <details wire:key="cliente-seccion-perfil" class="cliente-seccion" x-data="{ abierto: $wire.entangle('seccionPerfilLaboralAbierta') }" x-bind:open="abierto" @toggle="abierto = $event.target.open">
                        <summary><span><strong>3. Perfil laboral</strong><small>Ocupación e ingresos declarados</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Ocupación</span><input wire:model="nuevoCliente.ocupacion" class="venta-input" /></label>
                            <label><span>Trabajador</span><select wire:model="nuevoCliente.trabajador" class="venta-input"><option value="">Seleccionar</option><option>Dependiente</option><option>Independiente</option></select></label>
                            <label><span>Ingreso bruto</span><input wire:model="nuevoCliente.ingreso_bruto" wire:blur="formatearIngresoBruto($event.target.value)" inputmode="decimal" class="venta-input" placeholder="S/ 0.00" /></label>
                        </div>
                    </details>
                </div>

                <div class="cliente-modal-acciones"><x-filament::button type="button" wire:click="cerrarModalCliente" color="gray" outlined>Cancelar</x-filament::button><x-filament::button type="submit" color="success" class="cliente-guardar" :icon="\Filament\Support\Icons\Heroicon::OutlinedUserPlus">Guardar cliente</x-filament::button></div>
            </form>
        </div>
    @endif

    @if($ventaRegistradaCodigo)
        <div class="venta-modal-fondo" role="dialog" aria-modal="true" aria-labelledby="titulo-venta-registrada">
            {{-- Al culminar una venta ya se permite el contrato, igual que Imprimir() en FrmFichaRegistro.cs. --}}
            <div class="venta-modal venta-modal-venta-culminada"><span class="venta-modal-icono"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" /></span><h2 id="titulo-venta-registrada">¡Venta culminada correctamente!</h2><p>La operación <strong>{{ $ventaRegistradaCodigo }}</strong> fue registrada correctamente.</p><div class="venta-modal-detalles"><span>Cliente</span><strong>{{ $cliente }}</strong><span>Distribución</span><strong>{{ $this->distribucionSeleccionado['id'] }}</strong><span>Total</span><strong>{{ $moneda }} {{ number_format($tipoPago === 'contado' ? $this->importeVenta : $montoInicial + $this->totalFinanciado, 2) }}</strong></div><div class="venta-modal-acciones"><a class="fi-btn venta-modal-comprobante" target="_blank" rel="noopener" href="{{ route('contratos.imprimir', ['venta' => $ventaRegistradaCodigo]) }}"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedPrinter" /> CONTRATO</a><x-filament::button wire:click="regresarAlArbol" class="venta-modal-finalizar"><img src="{{ asset('images/icons/venta-inmobiliaria.png') }}" alt="" aria-hidden="true" /> FINALIZAR</x-filament::button></div></div>
        </div>
    @endif

    <x-interfaz.indicador-de-carga mensaje="Procesando la operación…" />
</x-filament-panels::page>
