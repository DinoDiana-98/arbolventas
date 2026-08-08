<x-filament-panels::page>
    <style>
        .fi-page-header,
        .fi-breadcrumbs,
        .fi-header {
            display: none !important;
        }

        .fi-page {
            width: 100% !important;
            max-width: none !important;
            padding: 0 !important;
        }

        .fi-body {
            background: var(--arbol-fondo) !important;
        }
    </style>

    <div class="arbol-ventas-app">
        <header class="arbol-encabezado">
            <div class="arbol-titulo">

                <h1>ÁRBOL DE VENTAS</h1>
            </div>

            <div class="arbol-buscador arbol-buscador-encabezado">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" />
                <input wire:model.live.debounce.400ms="busqueda" class="arbol-busqueda-global" type="search" placeholder="Código (AS, N, B1, 04), DNI o cliente..." />
            </div>

        </header>

        <main class="arbol-contenido">
            <section class="arbol-columna-principal">
                <div class="arbol-filtros">
                    <div class="arbol-filtros-grid">
                        <label>
                            <span>Proyecto</span>
                            <select wire:model.live="proyecto">
                                <option value="">Selecciona un proyecto</option>
                                @foreach($this->proyectosDisponibles as $opcion)
                                    <option value="{{ $opcion }}">{{ $this->catalogos['proyectos'][$opcion] ?? $opcion }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Zona</span>
                            <select wire:model.live="zona" @disabled(blank($proyecto))>
                                <option value="">Selecciona una zona</option>
                                @foreach($this->zonasDisponibles as $opcion)
                                    <option value="{{ $opcion }}">{{ $this->catalogos['zonas'][$opcion] ?? $opcion }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Bloque</span>
                            <select wire:model.live="bloque" @disabled(blank($zona))>
                                <option value="">Selecciona un bloque</option>
                                @foreach($this->bloquesDisponibles as $opcion)
                                    <option value="{{ $opcion }}">Bloque {{ $opcion }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Nivel</span>
                            <select wire:model.live="nivel" @disabled(blank($bloque))>
                                <option value="">Selecciona un nivel</option>
                                @foreach($this->nivelesDisponibles as $opcion)
                                    <option value="{{ $opcion }}">Nivel {{ $opcion }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <div class="arbol-filtros-pie">
                        <x-distribuciones.leyenda />
                        <button type="button" wire:click="$refresh" class="arbol-refrescar" aria-label="Actualizar distribuciones">
                            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowPath" />
                        </button>
                    </div>
                </div>

                <div class="arbol-contexto">
                    <div class="arbol-migas">
                    @if($this->filtrosCompletos)
                        <span>{{ $this->nombreProyecto }}</span>
                        <b>›</b>
                        <span>{{ $this->nombreZona }}</span>
                        <b>›</b>
                        <span>Bloque {{ $bloque }}</span>
                        <b>›</b>
                        <strong>Nivel {{ $nivel }}</strong>
                    @else
                        <span>Selecciona proyecto, zona, bloque y nivel para consultar distribuciones.</span>
                    @endif
                    </div>

                    <div class="arbol-buscador">
                        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedMagnifyingGlass" />
                        <input wire:model.live.debounce.400ms="busqueda" class="arbol-busqueda-global" type="search" placeholder="Código (AS, N, B1, 04), DNI o cliente..." />
                    </div>
                </div>

                <section class="arbol-tablero">
                    <div class="arbol-tablero-cabecera">
                        <div class="arbol-tablero-titulo">
                            <span><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedRectangleStack" /></span>
                            <strong>VISTA DE PLANTA{{ $this->filtrosCompletos ? ' - '.$this->nombreProyecto.' - Nivel '.$nivel : '' }}</strong>
                        </div>
                        <div class="arbol-selector-vista">
                            <button type="button" wire:click="cambiarVista('mapa')" class="{{ $modoVista === 'mapa' ? 'activo' : '' }}" aria-label="Vista cuadrícula" title="Vista cuadrícula" aria-pressed="{{ $modoVista === 'mapa' ? 'true' : 'false' }}">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedSquares2x2" />
                            </button>
                            <button type="button" wire:click="cambiarVista('lista')" class="{{ $modoVista === 'lista' ? 'activo' : '' }}" aria-label="Vista filas" title="Vista filas" aria-pressed="{{ $modoVista === 'lista' ? 'true' : 'false' }}">
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedListBullet" />
                            </button>
                        </div>
                    </div>

                    <div class="arbol-distribuciones-contenedor {{ $modoVista === 'lista' ? 'modo-lista' : '' }}" wire:loading.class="arbol-distribuciones-cargando">
                        @if(!$this->filtrosCompletos && blank($busqueda))
                            <div class="arbol-vacio">Completa el nivel para realizar la consulta de distribuciones.</div>
                        @else
                            @forelse($this->distribuciones as $distribucion)
                                <x-distribuciones.tarjeta
                                    :distribucion="$distribucion"
                                    :modo="$modoVista"
                                    :seleccionado="$distribucionSeleccionadoId === $distribucion['id']"
                                />
                            @empty
                                <div class="arbol-vacio">No se encontraron distribuciones relacionadas con la búsqueda.</div>
                            @endforelse
                        @endif
                    </div>
                </section>
            </section>

            <x-distribuciones.panel-detalle
                :distribucion="$this->distribucionSeleccionado"
                :modo-edicion="$modoEdicion"
                :formulario="$formularioDistribucion"
            />
        </main>
    </div>

    <x-interfaz.indicador-de-carga mensaje="Consultando disponibilidad de distribuciones…" />
</x-filament-panels::page>
