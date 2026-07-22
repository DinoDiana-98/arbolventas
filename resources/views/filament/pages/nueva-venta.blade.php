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
                <p>Nueva operación directa</p>
                <h1>{{ $paso === 1 ? 'Ficha de Registro - Venta' : 'Configuración de Cuotas' }}</h1>
            </div>
            <div class="venta-pasos" aria-label="Progreso de la venta">
                <span class="{{ $paso === 1 ? 'activo' : '' }}">1. Registro</span>
                <span class="{{ $paso === 2 ? 'activo' : '' }}">2. Financiamiento</span>
            </div>
        </header>

        @if(!$this->loteSeleccionado)
            <section class="venta-tarjeta venta-selector-inicial">
                <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" /><div><h2>Buscar lote disponible</h2><p>Consulta el catálogo JSON por código o cliente. También puedes iniciar desde el Árbol de Ventas.</p></div></div>
                <label><span>Buscar lote</span><input wire:model.live.debounce.300ms="busquedaLote" class="venta-input" placeholder="Ej.: A101 o nombre del cliente..." /></label>
                <div class="venta-resultados venta-resultados-lotes" aria-live="polite">
                    @forelse($this->lotesEncontrados as $opcion)
                        <button type="button" wire:click="seleccionarLote('{{ $opcion['id'] }}')" class="venta-cliente-opcion">
                            <span><strong>{{ $opcion['id'] }} · {{ $opcion['ubicacion'] }}</strong><small>{{ $opcion['distribucion'] }} · {{ $opcion['moneda'] }} {{ number_format($opcion['precioFinal'], 2) }}</small></span>
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRightCircle" />
                        </button>
                    @empty
                        <p class="venta-sin-resultados">No hay lotes disponibles con esa búsqueda.</p>
                    @endforelse
                </div>
                @error('loteId')<small class="venta-error">{{ $message }}</small>@enderror
            </section>
        @elseif($paso === 1)
            <div class="venta-disposicion">
                <main class="venta-formulario">
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBuildingOffice2" /><div><h2>Datos de distribución</h2><p>Información del lote seleccionada desde el Árbol de Ventas.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-3">
                            <label><span>ID distribución</span><input class="venta-input venta-input-lectura" value="{{ $this->loteSeleccionado['cuh'] }}" readonly /></label>
                            <label class="md:col-span-2"><span>Lote seleccionado</span><input class="venta-input venta-input-lectura" value="{{ $this->loteSeleccionado['id'] }} · {{ $this->loteSeleccionado['distribucion'] }}" readonly /></label>
                            <label><span>Proyecto</span><input class="venta-input venta-input-lectura" value="{{ $this->loteSeleccionado['proyecto'] }}" readonly /></label>
                            <label><span>Ubicación</span><input class="venta-input venta-input-lectura" value="{{ $this->loteSeleccionado['ubicacion'] }}" readonly /></label>
                            <label><span>Estado</span><input class="venta-input venta-input-lectura" value="{{ $this->loteSeleccionado['estado'] }}" readonly /></label>
                        </div>
                        <div class="venta-metricas">
                            <div><span>Área total</span><strong>{{ $this->loteSeleccionado['area'] }} m²</strong></div>
                            <div><span>Costo m²</span><strong>{{ $this->loteSeleccionado['moneda'] }} {{ number_format($this->loteSeleccionado['precioFinal'] / $this->loteSeleccionado['area'], 2) }}</strong></div>
                            <div><span>Precio base</span><strong>{{ $this->loteSeleccionado['moneda'] }} {{ number_format($this->loteSeleccionado['precioFinal'], 2) }}</strong></div>
                            <div><span>Precio de venta</span><strong class="venta-naranja">{{ $this->loteSeleccionado['moneda'] }} {{ number_format($this->importeVenta, 2) }}</strong></div>
                        </div>
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserCircle" /><div><h2>Vendedor responsable</h2><p>Asignación comercial de la operación.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-2">
                            <label><span>Buscar vendedor por documento o nombre</span><input wire:model.live.debounce.300ms="busquedaVendedor" class="venta-input" placeholder="Escribe documento o nombre..." />@error('vendedorDocumento')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label><span>Nombre</span><input wire:model="vendedor" class="venta-input venta-input-lectura" readonly placeholder="Se completa al seleccionar" />@error('vendedor')<small class="venta-error">{{ $message }}</small>@enderror</label>
                        </div>
                        <div class="venta-resultados" aria-live="polite">
                            @forelse($this->vendedoresEncontrados as $opcion)
                                <button type="button" wire:click="seleccionarVendedor('{{ $opcion['documento'] }}')" class="venta-cliente-opcion {{ $vendedorDocumento === $opcion['documento'] ? 'seleccionado' : '' }}">
                                    <span><strong>{{ $opcion['nombre'] }}</strong><small>{{ $opcion['documento'] }}</small></span>
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" />
                                </button>
                            @empty
                                <p class="venta-sin-resultados">No se encontraron vendedores con esa búsqueda.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-encabezado"><div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUsers" /><div><h2>Información del cliente</h2><p>Busca un cliente desde el catálogo JSON de demostración.</p></div></div></div>
                        <div class="venta-rejilla venta-rejilla-2">
                            <label><span>Buscar cliente por DNI o nombre</span><div class="venta-busqueda-cliente"><input wire:model="busquedaCliente" wire:keydown.enter.prevent="buscarCliente" class="venta-input" placeholder="DNI o nombre completo" /><x-filament::button type="button" wire:click="buscarCliente" :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass">Buscar</x-filament::button></div>@error('busquedaCliente')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label><span>Cliente principal seleccionado</span><input wire:model="cliente" class="venta-input venta-input-lectura" readonly placeholder="Busca un cliente para seleccionarlo" />@error('cliente')<small class="venta-error">{{ $message }}</small>@enderror</label>
                        </div>
                        <div class="venta-cliente-acciones"><span>¿No encuentras al cliente?</span><button type="button" wire:click="abrirModalCliente" class="venta-enlace-accion"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedUserPlus" />Crear cliente</button></div>
                        <div class="venta-resultados venta-resultados-clientes" aria-live="polite" hidden>
                            @forelse($this->clientesEncontrados as $opcion)
                                <button type="button" wire:click="seleccionarCliente('{{ $opcion['documento'] }}')" class="venta-cliente-opcion {{ $clienteDocumento === $opcion['documento'] ? 'seleccionado' : '' }}">
                                    <span><strong>{{ $opcion['nombre'] }}</strong><small>{{ $opcion['documento'] }} · {{ $opcion['telefono'] }}</small></span>
                                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" />
                                </button>
                            @empty
                                <p class="venta-sin-resultados">No se encontraron clientes con esa búsqueda.</p>
                            @endforelse
                        </div>
                        <div class="venta-rejilla venta-rejilla-3 mt-4">
                            <label><span>Documento</span><input wire:model="clienteDocumento" class="venta-input venta-input-lectura" readonly /></label>
                            <label><span>Teléfono</span><input wire:model="telefono" class="venta-input" /></label>
                            <label><span>Correo</span><input wire:model="correo" type="email" class="venta-input" /></label>
                        </div>
                        <div class="venta-titulares">
                            <div class="venta-titulares-accion"><label><span>Agregar titular secundario</span><select wire:model="documentoTitular" class="venta-input"><option value="">-- seleccionar cliente --</option>@foreach($this->clientesEncontrados as $opcion)<option value="{{ $opcion['documento'] }}">{{ $opcion['documento'] }} · {{ $opcion['nombre'] }}</option>@endforeach</select></label><x-filament::button wire:click="agregarTitular" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedPlus">Agregar titular</x-filament::button></div>@error('documentoTitular')<small class="venta-error">{{ $message }}</small>@enderror
                            <div class="venta-tabla-contenedor"><table class="venta-tabla"><thead><tr><th>Documento</th><th>Cliente</th><th>Teléfono</th><th></th></tr></thead><tbody>@forelse($titulares as $titular)<tr><td>{{ $titular['documento'] }}</td><td>{{ $titular['nombre'] }}</td><td>{{ $titular['telefono'] }}</td><td><button type="button" wire:click="quitarTitular('{{ $titular['documento'] }}')" class="venta-quitar" aria-label="Quitar titular"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedTrash" /></button></td></tr>@empty<tr><td colspan="4" class="venta-tabla-vacia">Sin titulares secundarios.</td></tr>@endforelse</tbody></table></div>
                        </div>
                        <div class="venta-rejilla venta-rejilla-2 mt-4"><label><span>Situación</span><select wire:model="situacion" class="venta-input"><option>Único propietario</option><option>Copropiedad</option><option>Persona jurídica</option></select></label><label><span>Glosa / observaciones</span><input wire:model="glosa" class="venta-input" placeholder="Notas adicionales de la venta" /></label></div>
                    </section>

                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedReceiptPercent" /><div>
                                <h2>Datos de venta y pago</h2><p>Condiciones que se registrarán con la operación.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-3"><label>
                            <span>Fecha de venta</span><input wire:model="fechaVenta" type="date" class="venta-input" /></label>
                            <label>
                                <span>Tipo de contrato</span><select wire:model="tipoContrato" class="venta-input">
                                    <option>Contrato</option><option>Separado</option><option>Reserva</option></select></label><label><span>Forma de pago</span>
                                    <select wire:model.live="tipoPago" class="venta-input"><option value="financiado">Financiado</option>
                                    <option value="contado">Contado</option></select></label><label>
                                        <span>Medio de pago</span><select wire:model="medioPago" class="venta-input"><option>Efectivo</option>
                                        <option>Transferencia</option><option>Cheque</option></select></label><label><span>Descuento (%)</span><input wire:model.live="descuento" type="number" min="0" max="100" step="0.01" class="venta-input" /></label><label><span>Moneda</span><select wire:model="moneda" class="venta-input"><option value="USD">Dólares (USD)</option><option value="PEN">Soles (PEN)</option></select></label><label><span>Tipo de cambio</span><input wire:model="tipoCambio" type="number" min="0" step="0.001" class="venta-input" /></label></div>
                    </section>

                    <div class="venta-acciones-pie"><x-filament::button wire:click="regresarAlArbol" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark">Cancelar proceso</x-filament::button><x-filament::button wire:click="avanzar" :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowRight">Continuar al paso 2</x-filament::button></div>
                </main>
                <x-ventas.resumen-operacion :lote="$this->loteSeleccionado" :cliente="$cliente" :vendedor="$vendedor" :descuento="$descuento" :importe="$this->importeVenta" />
            </div>
        @else
            <div class="venta-disposicion">
                <main class="venta-formulario">
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedDocumentCurrencyDollar" /><div><h2>Resumen de la operación</h2><p>Verifica el importe antes de generar el cronograma.</p></div></div>
                        <div class="venta-metricas venta-metricas-cuatro"><div><span>Lote</span><strong>{{ $this->loteSeleccionado['id'] }}</strong></div><div><span>Cliente</span><strong>{{ $cliente }}</strong></div><div><span>Monto inicial</span><strong>{{ $moneda }} {{ number_format($montoInicial, 2) }}</strong></div><div><span>Saldo a financiar</span><strong class="venta-naranja">{{ $moneda }} {{ number_format($this->saldoFinanciar, 2) }}</strong></div></div>
                    </section>
                    <section class="venta-tarjeta">
                        <div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCalculator" /><div><h2>Configuración de cuotas</h2><p>El cálculo se realiza en PHP mediante el caso de uso de financiamiento.</p></div></div>
                        <div class="venta-rejilla venta-rejilla-2"><label><span>Forma de pago</span><select wire:model.live="tipoPago" class="venta-input"><option value="financiado">Financiado</option><option value="contado">Contado</option></select></label><label><span>Monto inicial</span><input wire:model.live="montoInicial" type="number" min="0" max="{{ $this->importeVenta }}" step="0.01" class="venta-input" /></label>@if($tipoPago === 'financiado')<label><span>Tasa efectiva anual (%)</span><input wire:model.live="tasaAnual" type="number" min="0" max="100" step="0.1" class="venta-input" /></label><label><span>Número de cuotas</span><input wire:model.live="numeroCuotas" type="number" min="1" max="360" class="venta-input" /></label><label><span>Gastos administrativos</span><input wire:model.live="gastosAdministrativos" type="number" min="0" step="0.01" class="venta-input" /></label>@endif</div>
                        @if($tipoPago === 'financiado')<div class="mt-5"><x-filament::button wire:click="calcularCuotas" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath">Generar / recalcular cuotas</x-filament::button></div>@endif
                    </section>
                    @if($tipoPago === 'financiado')<section class="venta-tarjeta venta-cronograma"><div class="venta-seccion-encabezado"><div class="venta-seccion-titulo"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCalendarDays" /><div><h2>Cronograma de cuotas</h2><p>{{ count($cuotas) }} cuotas generadas.</p></div></div><span class="venta-insignia">{{ count($cuotas) }} cuotas</span></div><x-ventas.tabla-cuotas :cuotas="$cuotas" :moneda="$moneda" /></section>@endif
                    <div class="venta-acciones-pie"><x-filament::button wire:click="regresar" color="gray" outlined :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowLeft">Regresar</x-filament::button><x-filament::button wire:click="finalizarVenta" color="success" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle">Registrar venta</x-filament::button></div>
                    @error('loteId')<p class="venta-error">{{ $message }}</p>@enderror
                </main>
                <x-ventas.resumen-operacion :lote="$this->loteSeleccionado" :cliente="$cliente" :vendedor="$vendedor" :descuento="$descuento" :importe="$this->importeVenta" :saldo="$this->saldoFinanciar" :intereses="$this->totalIntereses" :total="$this->totalFinanciado" />
            </div>
        @endif
    </div>

    @if($modalClienteAbierto)
        <div class="venta-modal-fondo" role="dialog" aria-modal="true" aria-labelledby="titulo-nuevo-cliente">
            <form wire:submit="guardarNuevoCliente" class="venta-modal cliente-modal" data-tipo-documento="{{ $nuevoCliente['tipo_documento'] ?? 'DNI' }}">
                <div class="cliente-modal-cabecera">
                    <div><p>CATÁLOGO DE CLIENTES</p><h2 id="titulo-nuevo-cliente">Registrar cliente</h2></div>
                    <button type="button" wire:click="cerrarModalCliente" class="cliente-modal-cerrar" aria-label="Cerrar"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" /></button>
                </div>

                @if($errors->has('nuevoCliente.*'))
                    <div class="cliente-modal-errores" role="alert">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationCircle" />
                        <div><strong>Completa los campos obligatorios.</strong><ul>@foreach($errors->get('nuevoCliente.*') as $mensajes)@foreach($mensajes as $mensaje)<li>{{ $mensaje }}</li>@endforeach@endforeach</ul></div>
                    </div>
                @endif

                <div class="cliente-acordeon">
                    <details class="cliente-seccion" open>
                        <summary><span><strong>1. Identificación</strong><small>Documento y clasificación del cliente</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Código</span><input wire:model="nuevoCliente.codigo" class="venta-input venta-input-lectura" readonly /></label>
                            <label><span>Clase persona</span><select wire:model="nuevoCliente.clase_persona" class="venta-input"><option>Natural</option><option>Jurídica</option></select></label>
                            <label><span>Tipo persona</span><select wire:model="nuevoCliente.tipo_persona" class="venta-input"><option>Cliente</option><option>Prospecto</option></select></label>
                            <label><span>Tipo documento</span><select wire:model.live="nuevoCliente.tipo_documento" class="venta-input"><option>DNI</option><option>CE</option><option>RUC</option><option>Pasaporte</option></select></label>
                            <label><span>Nro. documento</span><input wire:model="nuevoCliente.documento" class="venta-input" />@error('nuevoCliente.documento')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label><span>Estado contribuyente</span><input wire:model="nuevoCliente.estado_contribuyente" class="venta-input" /></label>
                            <label><span>Condición</span><input wire:model="nuevoCliente.condicion" class="venta-input" /></label>
                        </div>
                    </details>

                    <details class="cliente-seccion" @if($errors->has('nuevoCliente.nombres') || $errors->has('nuevoCliente.fecha_nacimiento')) open @endif>
                        <summary><span><strong>2. Datos personales o empresariales</strong><small>Nombre, razón social y datos demográficos</small></span></summary>
                        <div class="cliente-formulario">
                            <label class="cliente-formulario-ancho"><span>Razón social</span><input wire:model="nuevoCliente.razon_social" class="venta-input" /></label>
                            <label><span>Apellido paterno</span><input wire:model="nuevoCliente.apellido_paterno" class="venta-input" /></label>
                            <label><span>Apellido materno</span><input wire:model="nuevoCliente.apellido_materno" class="venta-input" /></label>
                            <label class="cliente-formulario-ancho"><span>Nombres *</span><input wire:model="nuevoCliente.nombres" class="venta-input" />@error('nuevoCliente.nombres')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label><span>Estado civil</span><select wire:model="nuevoCliente.estado_civil" class="venta-input"><option>SOLTERO(A)</option><option>CASADO(A)</option><option>CONVIVIENTE</option><option>DIVORCIADO(A)</option><option>VIUDO(A)</option></select></label>
                            <label><span>Nro. hijos</span><input wire:model="nuevoCliente.numero_hijos" type="number" min="0" class="venta-input" /></label>
                            <label><span>Nacionalidad</span><input wire:model="nuevoCliente.nacionalidad" class="venta-input" /></label>
                            <label><span>Fecha de nacimiento</span><input wire:model="nuevoCliente.fecha_nacimiento" type="date" class="venta-input" />@error('nuevoCliente.fecha_nacimiento')<small class="venta-error">{{ $message }}</small>@enderror</label>
                        </div>
                    </details>

                    <details class="cliente-seccion" @if($errors->has('nuevoCliente.correo') || $errors->has('nuevoCliente.direccion')) open @endif>
                        <summary><span><strong>3. Contacto y ubicación</strong><small>Medios de contacto y domicilio</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Departamento</span><input wire:model="nuevoCliente.departamento" class="venta-input" /></label>
                            <label><span>Provincia</span><input wire:model="nuevoCliente.provincia" class="venta-input" /></label>
                            <label><span>Distrito</span><input wire:model="nuevoCliente.distrito" class="venta-input" /></label>
                            <label><span>Celular</span><input wire:model="nuevoCliente.celular" class="venta-input" placeholder="Ej.: 999 999 999" /></label>
                            <label><span>Teléfono</span><input wire:model="nuevoCliente.telefono" class="venta-input" /></label>
                            <label><span>RPM / RPC</span><input wire:model="nuevoCliente.rpm_rpc" class="venta-input" /></label>
                            <label><span>Correo</span><input wire:model="nuevoCliente.correo" type="email" class="venta-input" />@error('nuevoCliente.correo')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label class="cliente-formulario-ancho"><span>Dirección</span><textarea wire:model="nuevoCliente.direccion" class="venta-input cliente-textarea"></textarea>@error('nuevoCliente.direccion')<small class="venta-error">{{ $message }}</small>@enderror</label>
                            <label class="cliente-formulario-ancho"><span>Referencia</span><input wire:model="nuevoCliente.referencia" class="venta-input" /></label>
                        </div>
                    </details>

                    <details class="cliente-seccion">
                        <summary><span><strong>4. Perfil laboral</strong><small>Ocupación e ingresos declarados</small></span></summary>
                        <div class="cliente-formulario">
                            <label><span>Ocupación</span><input wire:model="nuevoCliente.ocupacion" class="venta-input" /></label>
                            <label><span>Trabajador</span><select wire:model="nuevoCliente.trabajador" class="venta-input"><option value="">Seleccionar</option><option>Dependiente</option><option>Independiente</option></select></label>
                            <label><span>Ingreso bruto</span><input wire:model="nuevoCliente.ingreso_bruto" type="number" min="0" step="0.01" class="venta-input" /></label>
                        </div>
                    </details>
                </div>

                <div class="cliente-modal-acciones"><x-filament::button type="button" wire:click="cerrarModalCliente" color="gray" outlined>Cancelar</x-filament::button><x-filament::button type="submit" :icon="\Filament\Support\Icons\Heroicon::OutlinedUserPlus">Guardar cliente</x-filament::button></div>
            </form>
        </div>
    @endif

    @if($ventaRegistradaCodigo)
        <div class="venta-modal-fondo" role="dialog" aria-modal="true" aria-labelledby="titulo-venta-registrada">
            <div class="venta-modal"><span class="venta-modal-icono"><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" /></span><h2 id="titulo-venta-registrada">¡Venta culminada correctamente!</h2><p>La operación <strong>{{ $ventaRegistradaCodigo }}</strong> se guardó en los datos JSON de demostración.</p><div class="venta-modal-detalles"><span>Cliente</span><strong>{{ $cliente }}</strong><span>Lote</span><strong>{{ $this->loteSeleccionado['id'] }}</strong><span>Total</span><strong>{{ $moneda }} {{ number_format($tipoPago === 'contado' ? $this->importeVenta : $montoInicial + $this->totalFinanciado, 2) }}</strong></div><div class="venta-modal-acciones"><a class="fi-btn fi-btn-color-primary" target="_blank" href="{{ route('contratos.imprimir', ['venta' => $ventaRegistradaCodigo]) }}">Imprimir contrato</a><x-filament::button wire:click="regresarAlArbol" color="gray" outlined>Finalizar</x-filament::button></div></div>
        </div>
    @endif

    <x-interfaz.indicador-de-carga mensaje="Procesando la operación…" />
</x-filament-panels::page>
