<?php

namespace App\Filament\Pages;

use App\Modules\Lotes\Aplicacion\ActualizarLote;
use App\Modules\Lotes\Aplicacion\BuscarLotes;
use App\Modules\Lotes\Aplicacion\ObtenerCatalogosDeLotes;
use App\Modules\Lotes\Aplicacion\ObtenerLote;
use App\Modules\Lotes\Dominio\EstadoLote;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorLote;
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

    public ?string $loteSeleccionadoId = null;

    public bool $modoEdicion = false;

    /** @var array<string, mixed> */
    public array $formularioLote = [];

    public function updatedProyecto(): void
    {
        $this->zona = null;
        $this->bloque = null;
        $this->nivel = null;
        $this->limpiarSeleccionDeLote();
    }

    public function updatedZona(): void
    {
        $this->bloque = null;
        $this->nivel = null;
        $this->limpiarSeleccionDeLote();
    }

    public function updatedBloque(): void
    {
        $this->nivel = null;
        $this->limpiarSeleccionDeLote();
    }

    public function updatedNivel(): void
    {
        $this->limpiarSeleccionDeLote();
    }

    public function cambiarVista(string $modo): void
    {
        $this->modoVista = in_array($modo, ['mapa', 'lista'], true) ? $modo : 'mapa';
    }

    public function seleccionarLote(string $id): void
    {
        if (! app(ObtenerLote::class)->ejecutar($id)) {
            Notification::make()->danger()->title('Lote no encontrado')->send();

            return;
        }

        $this->loteSeleccionadoId = $id;
        $this->modoEdicion = false;
        $this->formularioLote = [];
    }

    public function cerrarPanel(): void
    {
        $this->loteSeleccionadoId = null;
        $this->modoEdicion = false;
        $this->formularioLote = [];
    }

    public function iniciarVenta(): void
    {
        $lote = $this->loteSeleccionado;

        if (! $lote || ! EstadoLote::desdeEtiqueta((string) $lote['estado'])->permiteVenta()) {
            Notification::make()->warning()->title('El lote no esta disponible para venta')->send();

            return;
        }

        $this->redirect(NuevaVenta::getUrl(['lote' => $lote['id']]));
    }

    public function imprimirContrato(): void
    {
        if (! $this->loteSeleccionadoId) {
            return;
        }

        $venta = app(ObtenerVentaPorLote::class)->ejecutar($this->loteSeleccionadoId);

        if (! $venta) {
            Notification::make()->warning()->title('El lote no tiene un contrato para imprimir')->send();

            return;
        }

        $this->redirectRoute('contratos.imprimir', ['venta' => $venta['codigo']]);
    }

    public function activarEdicion(): void
    {
        if (! $this->loteSeleccionado) {
            return;
        }

        $this->modoEdicion = true;
        $this->formularioLote = $this->loteSeleccionado;
    }

    public function guardarEdicion(): void
    {
        $this->validate([
            'formularioLote.ubicacion' => ['required', 'string', 'max:255'],
            'formularioLote.distribucion' => ['required', 'string', 'max:500'],
            'formularioLote.cliente' => ['nullable', 'string', 'max:255'],
            'formularioLote.glosa' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            app(ActualizarLote::class)->ejecutar((string) $this->loteSeleccionadoId, $this->formularioLote);
            $this->modoEdicion = false;
            $this->formularioLote = [];
            unset($this->loteSeleccionado);

            Notification::make()->success()->title('Lote actualizado')->body('Los cambios se guardaron en los datos JSON de demostracion.')->send();
        } catch (DomainException $exception) {
            $this->addError('formularioLote', $exception->getMessage());
        }
    }

    #[Computed]
    public function catalogos(): array
    {
        return app(ObtenerCatalogosDeLotes::class)->ejecutar();
    }

    #[Computed]
    public function lotes(): array
    {
        if (! $this->filtrosCompletos) {
            return [];
        }

        return app(BuscarLotes::class)->ejecutar([
            'busqueda' => $this->busqueda,
            'proyecto' => $this->proyecto,
            'zona' => $this->zona,
            'bloque' => $this->bloque,
            'nivel' => $this->nivel,
        ]);
    }

    #[Computed]
    public function proyectosDisponibles(): array
    {
        return array_keys($this->catalogos['proyectos'] ?? []);
    }

    #[Computed]
    public function zonasDisponibles(): array
    {
        return $this->proyecto ? array_keys($this->catalogos['zonas'] ?? []) : [];
    }

    #[Computed]
    public function bloquesDisponibles(): array
    {
        return $this->proyecto && $this->zona ? ($this->catalogos['bloques'] ?? []) : [];
    }

    #[Computed]
    public function nivelesDisponibles(): array
    {
        return $this->proyecto && $this->zona && $this->bloque ? ($this->catalogos['niveles'] ?? []) : [];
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
    public function loteSeleccionado(): ?array
    {
        return app(ObtenerLote::class)->ejecutar($this->loteSeleccionadoId);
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

    private function limpiarSeleccionDeLote(): void
    {
        $this->loteSeleccionadoId = null;
        $this->modoEdicion = false;
        $this->formularioLote = [];
    }
}
