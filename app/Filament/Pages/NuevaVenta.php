<?php

namespace App\Filament\Pages;

use App\Modules\Clientes\Aplicacion\BuscarClientes;
use App\Modules\Clientes\Aplicacion\ObtenerCliente;
use App\Modules\Clientes\Aplicacion\RegistrarCliente;
use App\Modules\Comercial\Aplicacion\BuscarVendedores;
use App\Modules\Comercial\Aplicacion\ObtenerVendedor;
use App\Modules\Lotes\Aplicacion\BuscarLotes;
use App\Modules\Lotes\Aplicacion\ObtenerLote;
use App\Modules\Lotes\Dominio\EstadoLote;
use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use RuntimeException;

final class NuevaVenta extends Page
{
    protected static ?string $navigationLabel = 'Nueva Venta';

    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.nueva-venta';

    public int $paso = 1;

    public ?string $loteId = null;

    public string $busquedaLote = '';

    public string $busquedaCliente = '';

    public bool $modalClienteAbierto = false;

    /** @var array<string, mixed> */
    public array $nuevoCliente = [];

    public string $busquedaVendedor = '';

    public string $clienteDocumento = '';

    public string $cliente = '';

    public string $correo = '';

    public string $telefono = '';

    public string $documentoTitular = '';

    /** @var list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    public array $titulares = [];

    public string $vendedorDocumento = '';

    public string $vendedor = '';

    public string $situacion = 'Único propietario';

    public string $glosa = '';

    public string $fechaVenta = '';

    public string $tipoContrato = 'Contrato';

    public string $tipoPago = 'financiado';

    public string $medioPago = 'Efectivo';

    public float $descuento = 0;

    public string $moneda = 'USD';

    public float $tipoCambio = 3.5;

    public float $montoInicial = 0;

    public int $numeroCuotas = 120;

    public float $tasaAnual = 8.5;

    public float $gastosAdministrativos = 0;

    /** @var list<array{numero: int, fecha: string, amortizacion: float, intereses: float, cuota: float, saldo: float}> */
    public array $cuotas = [];

    public ?string $ventaRegistradaCodigo = null;

    public function mount(): void
    {
        $this->loteId = request()->query('lote');
        $lote = $this->loteSeleccionado;

        if ($lote && ! EstadoLote::desdeEtiqueta((string) $lote['estado'])->permiteVenta()) {
            $this->loteId = null;
        }

        $this->fechaVenta = now()->toDateString();
        $this->moneda = (string) ($this->loteSeleccionado['moneda'] ?? 'USD');
    }

    public function regresarAlArbol(): void
    {
        $this->redirect(ArbolDeVentas::getUrl());
    }

    public function seleccionarCliente(string $documento): void
    {
        $cliente = app(ObtenerCliente::class)->ejecutar($documento);

        if (! $cliente) {
            $this->addError('clienteDocumento', 'No se encontró el cliente seleccionado.');

            return;
        }

        $this->clienteDocumento = $cliente['documento'];
        $this->cliente = $cliente['nombre'];
        $this->telefono = $cliente['telefono'];
        $this->correo = $cliente['correo'];
        $this->resetErrorBag(['clienteDocumento', 'cliente']);
    }

    public function buscarCliente(): void
    {
        $criterio = trim($this->busquedaCliente);

        if ($criterio === '') {
            $this->addError('busquedaCliente', 'Ingresa un DNI o el nombre completo del cliente.');

            return;
        }

        $coincidencias = app(BuscarClientes::class)->ejecutar($criterio);
        $criterioNormalizado = mb_strtolower($criterio);
        $coincidenciasExactas = array_values(array_filter($coincidencias, static fn (array $cliente): bool =>
            $cliente['documento'] === $criterio
            || mb_strtolower((string) $cliente['nombre']) === $criterioNormalizado,
        ));

        $clienteEncontrado = count($coincidenciasExactas) === 1
            ? $coincidenciasExactas[0]
            : (count($coincidencias) === 1 ? $coincidencias[0] : null);

        if ($clienteEncontrado) {
            $this->seleccionarCliente($clienteEncontrado['documento']);
            $this->busquedaCliente = '';

            return;
        }

        if ($coincidencias === []) {
            $this->abrirModalCliente($criterio);

            return;
        }

        $this->addError('busquedaCliente', 'Hay varias coincidencias. Busca por DNI o escribe el nombre completo.');
    }

    public function abrirModalCliente(string $criterio = ''): void
    {
        $siguienteCodigo = count(app(BuscarClientes::class)->ejecutar()) + 1;

        $this->nuevoCliente = [
            'codigo' => 'CLI-'.str_pad((string) $siguienteCodigo, 5, '0', STR_PAD_LEFT),
            'clase_persona' => 'Natural',
            'tipo_persona' => 'Cliente',
            'tipo_documento' => 'DNI',
            'documento' => preg_match('/^\d+$/', $criterio) ? $criterio : '',
            'estado_contribuyente' => '',
            'condicion' => '',
            'razon_social' => '',
            'apellido_paterno' => '',
            'apellido_materno' => '',
            'nombres' => preg_match('/^\d+$/', $criterio) ? '' : $criterio,
            'estado_civil' => 'SOLTERO(A)',
            'numero_hijos' => 0,
            'nacionalidad' => 'PERUANA',
            'departamento' => '',
            'provincia' => '',
            'distrito' => '',
            'direccion' => '',
            'referencia' => '',
            'telefono' => '',
            'celular' => '',
            'fecha_nacimiento' => '',
            'rpm_rpc' => '',
            'correo' => '',
            'ocupacion' => '',
            'trabajador' => '',
            'ingreso_bruto' => '',
        ];
        $this->resetErrorBag('nuevoCliente');
        $this->modalClienteAbierto = true;
    }

    public function cerrarModalCliente(): void
    {
        $this->modalClienteAbierto = false;
        $this->nuevoCliente = [];
        $this->resetErrorBag('nuevoCliente');
    }

    public function updatedNuevoClienteTipoDocumento(string $tipoDocumento): void
    {
        if ($tipoDocumento === 'DNI') {
            $this->nuevoCliente['clase_persona'] = 'Natural';
        }

        if ($tipoDocumento === 'RUC') {
            $this->nuevoCliente['clase_persona'] = 'Jurídica';
        }

        $this->resetErrorBag([
            'nuevoCliente.documento',
            'nuevoCliente.nombres',
            'nuevoCliente.apellido_paterno',
            'nuevoCliente.razon_social',
        ]);
    }

    public function guardarNuevoCliente(): void
    {
        $reglas = [
            'nuevoCliente.codigo' => ['required', 'string', 'max:30'],
            'nuevoCliente.clase_persona' => ['required', 'in:Natural,Jurídica'],
            'nuevoCliente.tipo_persona' => ['required', 'string', 'max:50'],
            'nuevoCliente.tipo_documento' => ['required', 'string', 'max:20'],
            'nuevoCliente.documento' => ['required', 'string', 'max:30'],
            'nuevoCliente.nombres' => ['nullable', 'string', 'max:150'],
            'nuevoCliente.apellido_paterno' => ['nullable', 'string', 'max:100'],
            'nuevoCliente.apellido_materno' => ['nullable', 'string', 'max:100'],
            'nuevoCliente.razon_social' => ['nullable', 'string', 'max:200'],
            'nuevoCliente.correo' => ['nullable', 'email', 'max:150'],
            'nuevoCliente.telefono' => ['nullable', 'string', 'max:30'],
            'nuevoCliente.celular' => ['nullable', 'string', 'max:30'],
            'nuevoCliente.fecha_nacimiento' => ['nullable', 'date'],
            'nuevoCliente.numero_hijos' => ['nullable', 'integer', 'min:0', 'max:30'],
            'nuevoCliente.direccion' => ['nullable', 'string', 'max:500'],
        ];

        if (($this->nuevoCliente['tipo_documento'] ?? '') === 'DNI') {
            $reglas['nuevoCliente.documento'][] = 'digits:8';
            $reglas['nuevoCliente.nombres'][0] = 'required';
            $reglas['nuevoCliente.apellido_paterno'][0] = 'required';
        }

        if (($this->nuevoCliente['tipo_documento'] ?? '') === 'RUC') {
            $reglas['nuevoCliente.documento'][] = 'digits:11';
            $reglas['nuevoCliente.razon_social'][0] = 'required';
        }

        $this->validate($reglas, [
            'nuevoCliente.documento.required' => 'El número de documento es obligatorio.',
            'nuevoCliente.documento.digits' => 'El documento debe tener :digits dígitos.',
            'nuevoCliente.nombres.required' => 'Los nombres son obligatorios para un cliente con DNI.',
            'nuevoCliente.apellido_paterno.required' => 'El apellido paterno es obligatorio para un cliente con DNI.',
            'nuevoCliente.razon_social.required' => 'La razón social es obligatoria para un cliente con RUC.',
        ]);

        try {
            $cliente = app(RegistrarCliente::class)->ejecutar($this->nuevoCliente);
            $this->seleccionarCliente($cliente['documento']);
            $this->busquedaCliente = '';
            $this->cerrarModalCliente();
            Notification::make()->success()->title('Cliente registrado')->body('El cliente se guardó en el catálogo JSON.')->send();
        } catch (RuntimeException $exception) {
            $this->addError('nuevoCliente.documento', $exception->getMessage());
        }
    }

    public function seleccionarLote(string $id): void
    {
        $lote = app(ObtenerLote::class)->ejecutar($id);

        if (! $lote || ! EstadoLote::desdeEtiqueta((string) $lote['estado'])->permiteVenta()) {
            $this->addError('loteId', 'El lote seleccionado ya no está disponible para venta.');

            return;
        }

        $this->loteId = $id;
        $this->moneda = (string) ($lote['moneda'] ?? 'USD');
        $this->montoInicial = 0;
        $this->cuotas = [];
        $this->resetErrorBag('loteId');
    }

    public function seleccionarVendedor(string $documento): void
    {
        $vendedor = app(ObtenerVendedor::class)->ejecutar($documento);

        if (! $vendedor) {
            $this->addError('vendedorDocumento', 'No se encontró el vendedor seleccionado.');

            return;
        }

        $this->vendedorDocumento = $vendedor['documento'];
        $this->vendedor = $vendedor['nombre'];
        $this->resetErrorBag(['vendedorDocumento', 'vendedor']);
    }

    public function agregarTitular(): void
    {
        $cliente = app(ObtenerCliente::class)->ejecutar($this->documentoTitular);

        if (! $cliente) {
            $this->addError('documentoTitular', 'Selecciona un titular válido.');

            return;
        }

        if ($cliente['documento'] === $this->clienteDocumento) {
            $this->addError('documentoTitular', 'El cliente principal ya figura como titular.');

            return;
        }

        if (collect($this->titulares)->contains('documento', $cliente['documento'])) {
            $this->addError('documentoTitular', 'Este titular ya fue agregado.');

            return;
        }

        $this->titulares[] = $cliente;
        $this->documentoTitular = '';
        $this->resetErrorBag('documentoTitular');
    }

    public function quitarTitular(string $documento): void
    {
        $this->titulares = array_values(array_filter(
            $this->titulares,
            static fn (array $titular): bool => $titular['documento'] !== $documento,
        ));
    }

    public function updatedVendedorDocumento(): void
    {
        $vendedor = app(ObtenerVendedor::class)->ejecutar($this->vendedorDocumento);
        $this->vendedor = $vendedor['nombre'] ?? '';
    }

    public function updatedTipoPago(): void
    {
        if ($this->tipoPago !== 'contado') {
            return;
        }

        $this->montoInicial = $this->importeVenta;
        $this->numeroCuotas = 0;
        $this->tasaAnual = 0;
        $this->gastosAdministrativos = 0;
        $this->cuotas = [];
    }

    public function updatedDescuento(): void
    {
        if ($this->montoInicial > $this->importeVenta) {
            $this->montoInicial = $this->importeVenta;
        }
    }

    public function avanzar(): void
    {
        $this->validate($this->reglasRegistro());
        $this->paso = 2;
        $this->calcularCuotas();
    }

    public function regresar(): void
    {
        $this->paso = 1;
    }

    public function calcularCuotas(): void
    {
        $this->validate($this->reglasCondiciones());

        if ($this->tipoPago === 'contado') {
            $this->cuotas = [];

            return;
        }

        $this->cuotas = app(CalcularFinanciamiento::class)->ejecutar(
            $this->saldoFinanciar,
            $this->numeroCuotas,
            $this->tasaAnual,
            $this->gastosAdministrativos,
        );
    }

    public function finalizarVenta(): void
    {
        $this->validate([...$this->reglasRegistro(), ...$this->reglasCondiciones()]);

        if ($this->tipoPago !== 'contado' && count($this->cuotas) !== $this->numeroCuotas) {
            $this->calcularCuotas();
        }

        try {
            $venta = app(RegistrarVenta::class)->ejecutar((string) $this->loteId, [
                'cliente' => $this->cliente,
                'documento' => $this->clienteDocumento,
                'correo' => $this->correo,
                'telefono' => $this->telefono,
                'tipo_pago' => $this->tipoPago,
                'medio_pago' => $this->medioPago,
                'monto_inicial' => $this->montoInicial,
                'numero_cuotas' => $this->tipoPago === 'contado' ? 0 : $this->numeroCuotas,
                'tasa_anual' => $this->tipoPago === 'contado' ? 0 : $this->tasaAnual,
                'gastos_administrativos' => $this->tipoPago === 'contado' ? 0 : $this->gastosAdministrativos,
                'cronograma' => $this->cuotas,
                'vendedor' => $this->vendedor,
                'vendedor_documento' => $this->vendedorDocumento,
                'titulares' => $this->titulares,
                'situacion' => $this->situacion,
                'glosa' => $this->glosa,
                'fecha_venta' => $this->fechaVenta,
                'tipo_contrato' => $this->tipoContrato,
                'descuento' => $this->descuento,
                'moneda' => $this->moneda,
                'tipo_cambio' => $this->tipoCambio,
            ]);

            $this->ventaRegistradaCodigo = $venta['codigo'];
            Notification::make()->success()->title('Venta registrada')->body("Operación {$venta['codigo']} guardada en JSON.")->send();
        } catch (DomainException $exception) {
            $this->addError('loteId', $exception->getMessage());
        }
    }

    #[Computed]
    public function loteSeleccionado(): ?array
    {
        return app(ObtenerLote::class)->ejecutar($this->loteId);
    }

    #[Computed]
    public function clientesEncontrados(): array
    {
        return app(BuscarClientes::class)->ejecutar($this->busquedaCliente);
    }

    #[Computed]
    public function lotesEncontrados(): array
    {
        return array_values(array_filter(
            app(BuscarLotes::class)->ejecutar(['busqueda' => $this->busquedaLote]),
            static fn (array $lote): bool => EstadoLote::desdeEtiqueta((string) $lote['estado'])->permiteVenta(),
        ));
    }

    #[Computed]
    public function vendedoresEncontrados(): array
    {
        return app(BuscarVendedores::class)->ejecutar($this->busquedaVendedor);
    }

    #[Computed]
    public function importeVenta(): float
    {
        $precio = (float) ($this->loteSeleccionado['precioFinal'] ?? 0);

        return round($precio * (1 - min(max($this->descuento, 0), 100) / 100), 2);
    }

    #[Computed]
    public function saldoFinanciar(): float
    {
        return max(0, $this->importeVenta - $this->montoInicial);
    }

    #[Computed]
    public function totalIntereses(): float
    {
        return round(collect($this->cuotas)->sum('intereses'), 2);
    }

    #[Computed]
    public function totalFinanciado(): float
    {
        return round(collect($this->cuotas)->sum('cuota'), 2);
    }

    /** @return array<string, list<string>> */
    private function reglasRegistro(): array
    {
        return [
            'clienteDocumento' => ['required', 'string', 'min:8', 'max:30'],
            'cliente' => ['required', 'string', 'min:3', 'max:255'],
            'correo' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'min:6', 'max:30'],
            'vendedorDocumento' => ['required', 'string', 'min:8', 'max:30'],
            'vendedor' => ['required', 'string', 'min:3', 'max:255'],
            'situacion' => ['required', 'in:Único propietario,Copropiedad,Persona jurídica'],
            'glosa' => ['nullable', 'string', 'max:1000'],
            'fechaVenta' => ['required', 'date'],
            'tipoContrato' => ['required', 'in:Contrato,Separado,Reserva'],
            'medioPago' => ['required', 'in:Efectivo,Transferencia,Cheque'],
            'descuento' => ['required', 'numeric', 'min:0', 'max:100'],
            'moneda' => ['required', 'in:USD,PEN'],
            'tipoCambio' => ['required', 'numeric', 'min:0'],
        ];
    }

    /** @return array<string, list<string>> */
    private function reglasCondiciones(): array
    {
        $reglas = [
            'tipoPago' => ['required', 'in:contado,financiado'],
            'montoInicial' => ['required', 'numeric', 'min:0', 'max:'.$this->importeVenta],
            'gastosAdministrativos' => ['nullable', 'numeric', 'min:0'],
        ];

        if ($this->tipoPago === 'financiado') {
            $reglas['numeroCuotas'] = ['required', 'integer', 'min:1', 'max:360'];
            $reglas['tasaAnual'] = ['required', 'numeric', 'min:0', 'max:100'];
        }

        return $reglas;
    }
}
