<?php

namespace App\Filament\Pages;

use App\Modules\Clientes\Aplicacion\ObtenerCliente;
use App\Modules\Distribuciones\Aplicacion\ActualizarDistribucion;
use App\Modules\Distribuciones\Aplicacion\BuscarDistribuciones;
use App\Modules\Distribuciones\Aplicacion\CambiarEstadoDeDistribucion;
use App\Modules\Distribuciones\Aplicacion\ObtenerCatalogosDeDistribuciones;
use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorDistribucion;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;

final class ArbolDeVentas extends Page
{
    protected static ?string $navigationLabel = 'Arbol de Ventas';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $slug = 'arbol-ventas';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.arbol-ventas';

    public ?string $proyecto = null;

    public ?string $zona = null;

    public ?string $bloque = null;

    public ?string $nivel = null;

    public string $busqueda = '';

    public string $modoVista = 'mapa';

    public ?string $distribucionSeleccionadoId = null;

    public bool $modoEdicion = false;

    public string $estadoDestino = '';

    public string $motivoEstado = '';

    public bool $confirmacionCambioEstadoAbierta = false;

    public bool $modalVentaAbierto = false;

    /** @var array<string, mixed> */
    public array $formularioVenta = [];

    /** @var array<string, mixed> */
    public array $formularioDistribucion = [];

    public function updatedProyecto(): void
    {
        $this->zona = null;
        $this->bloque = null;
        $this->nivel = null;
        $this->limpiarSeleccionDeDistribucion();
    }

    public function updatedZona(): void
    {
        $this->bloque = null;
        $this->nivel = null;
        $this->limpiarSeleccionDeDistribucion();
    }

    public function updatedBloque(): void
    {
        $this->nivel = null;
        $this->limpiarSeleccionDeDistribucion();
    }

    public function updatedNivel(): void
    {
        $this->limpiarSeleccionDeDistribucion();
    }

    public function cambiarVista(string $modo): void
    {
        $this->modoVista = in_array($modo, ['mapa', 'lista'], true) ? $modo : 'mapa';
    }

    public function seleccionarDistribucion(string $id): void
    {
        $distribucion = app(ObtenerDistribucion::class)->ejecutar($id);

        if (! $distribucion) {
            Notification::make()->danger()->title('Distribución no encontrada')->send();

            return;
        }

        // La selección hecha desde una búsqueda lleva los filtros al contexto real de la distribución.
        $this->proyecto = (string) $distribucion['proyecto'];
        $this->zona = (string) $distribucion['zona'];
        $this->bloque = (string) $distribucion['bloque'];
        $this->nivel = (string) $distribucion['nivel'];
        $this->busqueda = '';
        $this->distribucionSeleccionadoId = $id;
        $this->modoEdicion = false;
        $this->formularioDistribucion = [];
        $this->estadoDestino = '';
        $this->motivoEstado = '';
        $this->confirmacionCambioEstadoAbierta = false;
        $this->modalVentaAbierto = false;
        $this->formularioVenta = [];
    }

    public function cerrarPanel(): void
    {
        $this->distribucionSeleccionadoId = null;
        $this->modoEdicion = false;
        $this->formularioDistribucion = [];
        $this->estadoDestino = '';
        $this->motivoEstado = '';
        $this->confirmacionCambioEstadoAbierta = false;
        $this->modalVentaAbierto = false;
        $this->formularioVenta = [];
    }

    public function imprimirDocumento(): void
    {
        if (! $this->distribucionSeleccionadoId) {
            return;
        }

        // No enviamos al usuario a un contrato si el estado aún no representa una venta definitiva.
        $this->redirect($this->documentoUrl ?? route('comprobantes.distribucion.imprimir', [
            'distribucion' => $this->distribucionSeleccionadoId,
        ]));
    }

    #[Computed]
    public function documentoUrl(): ?string
    {
        if (! $this->distribucionSeleccionadoId) {
            return null;
        }

        $distribucion = $this->distribucionSeleccionado;
        $venta = app(ObtenerVentaPorDistribucion::class)->ejecutar($this->distribucionSeleccionadoId);

        // Regla tomada del flujo de C#: contrato únicamente después de vender o entregar.
        if ($venta && in_array($distribucion['estado'] ?? null, ['Vendido', 'Entregado'], true)) {
            return route('contratos.imprimir', ['venta' => $venta['codigo']]);
        }

        return route('comprobantes.distribucion.imprimir', ['distribucion' => $this->distribucionSeleccionadoId]);
    }

    #[Computed]
    public function puedeImprimirContrato(): bool
    {
        $distribucion = $this->distribucionSeleccionado;

        return in_array($distribucion['estado'] ?? null, ['Vendido', 'Entregado'], true)
            && app(ObtenerVentaPorDistribucion::class)->ejecutar((string) ($distribucion['id'] ?? '')) !== null;
    }

    public function abrirVenta(): void
    {
        $distribucion = $this->distribucionSeleccionado;

        if (! $distribucion || ! EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->permiteVenta()) {
            Notification::make()->warning()->title('El distribucion no está habilitado para registrar una venta.')->send();

            return;
        }

        // La venta solo puede iniciarse desde un distribucion habilitado del árbol.
        session()->put('ventas.distribucion_en_proceso', $distribucion['id']);
        session()->forget('ventas.modo_en_proceso');

        $this->redirect(NuevaVenta::getUrl());
    }

    public function editarVenta(): void
    {
        $distribucion = $this->distribucionSeleccionado;

        if (! $distribucion || EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']) !== EstadoDistribucion::Vendido) {
            Notification::make()->warning()->title('Solo puedes editar una venta registrada.')->send();

            return;
        }

        if (! app(ObtenerVentaPorDistribucion::class)->ejecutar((string) $distribucion['id'])) {
            Notification::make()->warning()->title('No se encontró la venta asociada al distribucion.')->send();

            return;
        }

        session()->put('ventas.distribucion_en_proceso', $distribucion['id']);
        session()->put('ventas.modo_en_proceso', 'editar');

        $this->redirect(NuevaVenta::getUrl());
    }

    public function cerrarVenta(): void
    {
        $this->modalVentaAbierto = false;
        $this->formularioVenta = [];
        $this->resetErrorBag('formularioVenta');
    }

    public function registrarVenta(): void
    {
        $distribucion = $this->distribucionSeleccionado;
        $precioFinal = (float) ($distribucion['precioFinal'] ?? 0);
        $reglas = [
            'formularioVenta.cliente' => ['required', 'string', 'min:3', 'max:255'],
            'formularioVenta.documento' => ['required', 'string', 'min:8', 'max:30'],
            'formularioVenta.tipo_pago' => ['required', 'in:contado,financiado'],
            'formularioVenta.monto_inicial' => ['required', 'numeric', 'min:0', 'max:'.$precioFinal],
            'formularioVenta.glosa' => ['nullable', 'string', 'max:1000'],
        ];

        if (($this->formularioVenta['tipo_pago'] ?? null) === 'financiado') {
            $reglas['formularioVenta.numero_cuotas'] = ['required', 'integer', 'min:1', 'max:360'];
            $reglas['formularioVenta.tasa_anual'] = ['required', 'numeric', 'min:0', 'max:100'];
            $reglas['formularioVenta.gastos_administrativos'] = ['nullable', 'numeric', 'min:0'];
        }

        $this->validate($reglas);

        try {
            $montoInicial = (float) $this->formularioVenta['monto_inicial'];
            $esFinanciado = $this->formularioVenta['tipo_pago'] === 'financiado';
            $cronograma = $esFinanciado
                ? app(CalcularFinanciamiento::class)->ejecutar(
                    max(0, $precioFinal - $montoInicial),
                    (int) $this->formularioVenta['numero_cuotas'],
                    (float) $this->formularioVenta['tasa_anual'],
                    (float) ($this->formularioVenta['gastos_administrativos'] ?? 0),
                )
                : [];

            $venta = app(RegistrarVenta::class)->ejecutar((string) $this->distribucionSeleccionadoId, [
                'cliente' => $this->formularioVenta['cliente'],
                'documento' => $this->formularioVenta['documento'],
                'tipo_pago' => $this->formularioVenta['tipo_pago'],
                'monto_inicial' => $montoInicial,
                'numero_cuotas' => $esFinanciado ? (int) $this->formularioVenta['numero_cuotas'] : 0,
                'tasa_anual' => $esFinanciado ? (float) $this->formularioVenta['tasa_anual'] : 0,
                'gastos_administrativos' => $esFinanciado ? (float) ($this->formularioVenta['gastos_administrativos'] ?? 0) : 0,
                'cronograma' => $cronograma,
                'glosa' => $this->formularioVenta['glosa'] ?? '',
                'moneda' => (string) ($distribucion['moneda'] ?? 'USD'),
            ]);

            $this->cerrarVenta();
            unset($this->distribucionSeleccionado, $this->distribuciones);
            Notification::make()->success()->title('Venta registrada')->body("Operación {$venta['codigo']} guardada correctamente.")->send();
        } catch (DomainException $exception) {
            $this->addError('formularioVenta', $exception->getMessage());
        }
    }

    public function activarEdicion(): void
    {
        $distribucion = $this->distribucionSeleccionado;

        if (! $distribucion) {
            return;
        }

        // Un distribucion entregado ya cerró su proceso comercial y no admite cambios desde el árbol.
        if (EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']) === EstadoDistribucion::Entregado) {
            Notification::make()->warning()->title('El distribucion entregado no permite editar la venta.')->send();

            return;
        }

        if (EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']) === EstadoDistribucion::Vendido) {
            $this->editarVenta();

            return;
        }

        $this->modoEdicion = true;
        $this->formularioDistribucion = $distribucion;
    }

    public function cerrarEdicion(): void
    {
        $this->modoEdicion = false;
        $this->formularioDistribucion = [];
        $this->estadoDestino = '';
        $this->motivoEstado = '';
        $this->confirmacionCambioEstadoAbierta = false;
        $this->resetErrorBag(['formularioDistribucion', 'estadoDestino', 'motivoEstado']);
    }

    public function guardarEdicion(): void
    {
        $this->validate([
            'formularioDistribucion.ubicacion' => ['required', 'string', 'max:255'],
            'formularioDistribucion.distribucion' => ['required', 'string', 'max:500'],
            'formularioDistribucion.cliente' => ['nullable', 'string', 'max:255'],
            'formularioDistribucion.cliente_documento' => ['nullable', 'string', 'max:30'],
            'formularioDistribucion.glosa' => ['nullable', 'string', 'max:1000'],
        ]);

        if (filled($this->estadoDestino)) {
            $this->cambiarEstado();

            return;
        }

        try {
            app(ActualizarDistribucion::class)->ejecutar((string) $this->distribucionSeleccionadoId, $this->formularioDistribucion);
            $this->modoEdicion = false;
            $this->formularioDistribucion = [];
            unset($this->distribucionSeleccionado);

            Notification::make()->success()->title('Distribución actualizada')->body('Los cambios se guardaron correctamente.')->send();
        } catch (DomainException $exception) {
            $this->addError('formularioDistribucion', $exception->getMessage());
        }
    }

    public function cambiarEstado(): void
    {
        $this->validate([
            'estadoDestino' => ['required', 'string'],
        ], [
            'estadoDestino.required' => 'Selecciona el nuevo estado de la distribución.',
        ]);

        $distribucion = $this->distribucionSeleccionado;
        $destino = EstadoDistribucion::tryFrom($this->estadoDestino);

        if ($destino === EstadoDistribucion::Vendido) {
            $this->addError('estadoDestino', 'Para vender el distribucion debes usar el botón VENTA.');

            return;
        }

        if (! $distribucion || ! $destino || ! EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->puedeCambiarA($destino)) {
            $this->addError('estadoDestino', 'El cambio de estado seleccionado ya no está permitido.');

            return;
        }

        $glosaActual = trim((string) ($distribucion['glosa'] ?? ''));
        $glosaEditada = trim((string) ($this->formularioDistribucion['glosa'] ?? ''));

        if ($glosaEditada === '' || $glosaEditada === $glosaActual) {
            $this->addError('formularioDistribucion.glosa', 'Para cambiar el estado debes actualizar la glosa de la distribución.');

            return;
        }

        $this->confirmacionCambioEstadoAbierta = true;
    }

    public function cancelarCambioEstado(): void
    {
        $this->confirmacionCambioEstadoAbierta = false;
    }

    public function confirmarCambioEstado(): void
    {
        if (! $this->confirmacionCambioEstadoAbierta) {
            return;
        }

        try {
            $glosaEditada = trim((string) ($this->formularioDistribucion['glosa'] ?? ''));

            app(CambiarEstadoDeDistribucion::class)->ejecutar(
                (string) $this->distribucionSeleccionadoId,
                EstadoDistribucion::desdeEtiqueta($this->estadoDestino),
                $glosaEditada,
            );
            app(ActualizarDistribucion::class)->ejecutar((string) $this->distribucionSeleccionadoId, $this->formularioDistribucion);

            $this->estadoDestino = '';
            $this->motivoEstado = '';
            $this->confirmacionCambioEstadoAbierta = false;
            unset($this->distribucionSeleccionado, $this->distribuciones);

            Notification::make()->success()->title('Estado actualizado')->send();
        } catch (\InvalidArgumentException|DomainException $exception) {
            $this->addError('estadoDestino', $exception->getMessage());
        }
    }

    public function updatedEstadoDestino(): void
    {
        $this->resetErrorBag(['estadoDestino', 'formularioDistribucion.glosa']);
    }

    #[Computed]
    public function catalogos(): array
    {
        return app(ObtenerCatalogosDeDistribuciones::class)->ejecutar();
    }

    #[Computed]
    public function distribuciones(): array
    {
        if (! $this->filtrosCompletos && blank($this->busqueda)) {
            return [];
        }

        $filtros = ['busqueda' => $this->busqueda];

        // Cuando hay texto se consulta todo el JSON, no solo el nivel que quedó seleccionado.
        if (blank($this->busqueda)) {
            $filtros += [
                'proyecto' => $this->proyecto,
                'zona' => $this->zona,
                'bloque' => $this->bloque,
                'nivel' => $this->nivel,
            ];
        }

        return app(BuscarDistribuciones::class)->ejecutar($filtros);
    }

    #[Computed]
    public function proyectosDisponibles(): array
    {
        $proyectos = $this->catalogos['proyectos'] ?? [];

        return $this->ordenarOpciones(array_keys($proyectos), $proyectos);
    }

    #[Computed]
    public function zonasDisponibles(): array
    {
        $zonas = $this->catalogos['zonas'] ?? [];

        return $this->proyecto ? $this->ordenarOpciones(array_keys($zonas), $zonas) : [];
    }

    #[Computed]
    public function bloquesDisponibles(): array
    {
        return $this->proyecto && $this->zona
            ? $this->ordenarOpciones($this->catalogos['bloques'] ?? [])
            : [];
    }

    #[Computed]
    public function nivelesDisponibles(): array
    {
        return $this->proyecto && $this->zona && $this->bloque
            ? $this->ordenarOpciones($this->catalogos['niveles'] ?? [])
            : [];
    }

    #[Computed]
    public function filtrosCompletos(): bool
    {
        return filled($this->proyecto)
            && filled($this->zona)
            && filled($this->bloque)
            && filled($this->nivel);
    }

    #[Computed]
    public function distribucionSeleccionado(): ?array
    {
        return app(ObtenerDistribucion::class)->ejecutar($this->distribucionSeleccionadoId);
    }

    #[Computed]
    public function nombreProyecto(): string
    {
        return $this->catalogos['proyectos'][$this->proyecto] ?? 'Selecciona un proyecto';
    }

    #[Computed]
    public function nombreZona(): string
    {
        return $this->catalogos['zonas'][$this->zona] ?? 'Selecciona una zona';
    }

    /** @return list<EstadoDistribucion> */
    #[Computed]
    public function estadosDisponibles(): array
    {
        $distribucion = $this->distribucionSeleccionado;

        if (! $distribucion) {
            return [];
        }

        return array_values(array_filter(
            EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->transicionesPermitidas(),
            static fn (EstadoDistribucion $estado): bool => $estado !== EstadoDistribucion::Vendido,
        ));
    }

    #[Computed]
    public function puedeIniciarVenta(): bool
    {
        $distribucion = $this->distribucionSeleccionado;

        return $distribucion
            && EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->permiteVenta();
    }

    #[Computed]
    public function requiereMotivoParaEstadoSeleccionado(): bool
    {
        return EstadoDistribucion::tryFrom($this->estadoDestino)?->requiereMotivo() ?? false;
    }

    #[Computed]
    public function muestraDatosDeCliente(): bool
    {
        $estado = EstadoDistribucion::tryFrom((string) ($this->distribucionSeleccionado['estado'] ?? ''));

        return $estado?->muestraDatosDeCliente() ?? false;
    }

    /** @return array{documento: string, nombre: string, telefono: string, correo: string}|null */
    #[Computed]
    public function clienteDelDistribucionSeleccionado(): ?array
    {
        if (! $this->muestraDatosDeCliente) {
            return null;
        }

        $distribucion = $this->distribucionSeleccionado;
        $venta = $distribucion ? app(ObtenerVentaPorDistribucion::class)->ejecutar((string) $distribucion['id']) : null;
        $documento = trim((string) ($distribucion['cliente_documento'] ?? $venta['documento'] ?? ''));
        $cliente = $documento !== '' ? app(ObtenerCliente::class)->ejecutar($documento) : null;

        return [
            'documento' => $cliente['documento'] ?? $documento,
            'nombre' => $cliente['nombre'] ?? (string) ($distribucion['cliente'] ?? $venta['cliente'] ?? ''),
            'telefono' => $cliente['telefono'] ?? (string) ($venta['telefono'] ?? ''),
            'correo' => $cliente['correo'] ?? (string) ($venta['correo'] ?? ''),
        ];
    }

    private function limpiarSeleccionDeDistribucion(): void
    {
        $this->distribucionSeleccionadoId = null;
        $this->modoEdicion = false;
        $this->formularioDistribucion = [];
        $this->estadoDestino = '';
        $this->motivoEstado = '';
        $this->confirmacionCambioEstadoAbierta = false;
        $this->modalVentaAbierto = false;
        $this->formularioVenta = [];
    }

    /** @param list<string> $opciones @param array<string, string> $etiquetas */
    private function ordenarOpciones(array $opciones, array $etiquetas = []): array
    {
        usort($opciones, static fn (string $primera, string $segunda): int => strnatcasecmp(
            $etiquetas[$primera] ?? $primera,
            $etiquetas[$segunda] ?? $segunda,
        ));

        return $opciones;
    }
}
