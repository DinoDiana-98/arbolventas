<?php

namespace App\Filament\Pages;

use App\Modules\Clientes\Aplicacion\BuscarClientes;
use App\Modules\Clientes\Aplicacion\ObtenerCliente;
use App\Modules\Clientes\Aplicacion\RegistrarCliente;
use App\Modules\Comercial\Aplicacion\BuscarVendedores;
use App\Modules\Comercial\Aplicacion\ObtenerVendedor;
use App\Modules\Distribuciones\Aplicacion\BuscarDistribuciones;
use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use App\Modules\Ventas\Aplicacion\ActualizarVenta;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorDistribucion;
use App\Modules\Ventas\Aplicacion\ObtenerParametrosFinancieros;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use RuntimeException;

final class NuevaVenta extends Page
{
    private const UBIGEOS_CACHE_KEY = 'catalogo.ubigeos-peru.v3';

    protected static ?string $navigationLabel = 'Nueva Venta';

    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.nueva-venta';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public int $paso = 1;

    public ?string $distribucionId = null;

    public string $busquedaDistribucion = '';

    public string $busquedaCliente = '';

    public bool $modalClienteAbierto = false;

    public bool $seccionDatosClienteAbierta = true;

    public bool $seccionContactoAbierta = false;

    public bool $seccionPerfilLaboralAbierta = false;

    /** @var array<string, mixed> */
    public array $nuevoCliente = [];

    public string $clienteDocumento = '';

    public string $cliente = '';

    public string $correo = '';

    public string $telefono = '';

    public string $documentoTitular = '';

    public string $busquedaTitular = '';

    /** @var list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    public array $titulares = [];

    public string $vendedorDocumento = '';

    public string $vendedor = '';

    public string $busquedaVendedor = '';

    public string $situacion = 'Único propietario';

    public string $glosa = '';

    public string $fechaVenta = '';

    public string $tipoContrato = 'Contrato';

    public string $tipoPago = 'financiado';

    public string $medioPago = 'Efectivo';

    public string $medioCompra = 'Lead';

    public float $descuento = 0;

    public string $moneda = 'USD';

    public float $tipoCambio = 3.5;

    public float $montoInicial = 0;

    public ?int $numeroCuotas = null;

    public float $tasaAnual = 8.5;

    public float $gastosAdministrativos = 0;

    // Llegan del repositorio de parámetros; luego MySQL los entregará sin cambiar el cálculo.
    public string $tipoInteres = 'TEA';

    public int $mesesDeGracia = 0;

    /** @var list<array{numero: int, fecha: string, amortizacion: float, intereses: float, cuota: float, saldo: float}> */
    public array $cuotas = [];

    public bool $cronogramaEnEdicion = false;

    public ?string $ventaRegistradaCodigo = null;

    public bool $modoEdicionVenta = false;

    public function mount(): void
    {
        $distribucionId = session('ventas.distribucion_en_proceso');

        if (! is_string($distribucionId) || $distribucionId === '') {
            $this->redirect(ArbolDeVentas::getUrl());

            return;
        }

        $this->modoEdicionVenta = session('ventas.modo_en_proceso') === 'editar';
        $this->distribucionId = $distribucionId;
        $distribucion = $this->distribucionSeleccionado;

        $estado = $distribucion ? EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado']) : null;
        $puedeContinuar = $this->modoEdicionVenta
            ? $estado === EstadoDistribucion::Vendido && app(ObtenerVentaPorDistribucion::class)->ejecutar($distribucionId) !== null
            : $estado?->permiteVenta();

        if (! $distribucion || ! $puedeContinuar) {
            session()->forget('ventas.distribucion_en_proceso');
            session()->forget('ventas.modo_en_proceso');
            $this->redirect(ArbolDeVentas::getUrl());

            return;
        }

        $this->fechaVenta = now()->toDateString();
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->aplicarParametrosFinancieros();

        if ($this->modoEdicionVenta) {
            $this->cargarVentaExistente();
        } elseif ($estado === EstadoDistribucion::SeparadoCliente) {
            $this->forzarPagoContado();
        }
    }

    public function regresarAlArbol(): void
    {
        session()->forget('ventas.distribucion_en_proceso');
        session()->forget('ventas.modo_en_proceso');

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
        $this->busquedaCliente = '';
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
            'tipo_persona' => 'Natural',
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
            'nacionalidad' => '',
            'ubigeo_departamento' => '',
            'ubigeo_provincia' => '',
            'ubigeo_distrito' => '',
            'departamento' => '',
            'provincia' => '',
            'distrito' => '',
            'direccion' => '',
            'referencia' => '',
            'celular' => '',
            'fecha_nacimiento' => '',
            'correo' => '',
            'ocupacion' => '',
            'trabajador' => '',
            'ingreso_bruto' => '',
        ];
        $this->limpiarErroresDeNuevoCliente();
        $this->seccionDatosClienteAbierta = true;
        $this->seccionContactoAbierta = false;
        $this->seccionPerfilLaboralAbierta = false;
        $this->modalClienteAbierto = true;
    }

    public function cerrarModalCliente(): void
    {
        $this->modalClienteAbierto = false;
        $this->nuevoCliente = [];
        $this->seccionDatosClienteAbierta = true;
        $this->seccionContactoAbierta = false;
        $this->seccionPerfilLaboralAbierta = false;
        $this->limpiarErroresDeNuevoCliente();
    }

    public function updatedNuevoClienteTipoDocumento(string $tipoDocumento): void
    {
        if ($tipoDocumento === 'DNI') {
            $this->nuevoCliente['clase_persona'] = 'Natural';
            $this->nuevoCliente['tipo_persona'] = 'Natural';
        }

        if ($tipoDocumento === 'RUC') {
            $this->nuevoCliente['clase_persona'] = 'Jurídica';
            $this->nuevoCliente['tipo_persona'] = 'Jurídica';
        }

        $this->limpiarCamposSegunTipoPersona(($this->nuevoCliente['tipo_persona'] ?? 'Natural') === 'Jurídica');

        $this->limpiarErroresDeNuevoCliente();
    }

    public function updatedNuevoClienteTipoPersona(string $tipoPersona): void
    {
        $esPersonaJuridica = $tipoPersona === 'Jurídica';

        $this->nuevoCliente['clase_persona'] = $esPersonaJuridica ? 'Jurídica' : 'Natural';
        $this->nuevoCliente['tipo_documento'] = $esPersonaJuridica
            ? 'RUC'
            : (($this->nuevoCliente['tipo_documento'] ?? '') === 'RUC' ? 'DNI' : ($this->nuevoCliente['tipo_documento'] ?? 'DNI'));

        $this->limpiarCamposSegunTipoPersona($esPersonaJuridica);
        $this->limpiarErroresDeNuevoCliente();
    }

    public function updatedNuevoClienteUbigeoDepartamento(string $codigo): void
    {
        $departamento = $this->ubigeo($codigo, '00', '00');

        $this->nuevoCliente['departamento'] = $departamento['nombre'] ?? '';
        $this->nuevoCliente['ubigeo_provincia'] = '';
        $this->nuevoCliente['provincia'] = '';
        $this->nuevoCliente['ubigeo_distrito'] = '';
        $this->nuevoCliente['distrito'] = '';
        $this->limpiarErroresDeNuevoCliente();
    }

    public function updatedNuevoClienteUbigeoProvincia(string $codigo): void
    {
        $provincia = $this->ubigeo(
            (string) ($this->nuevoCliente['ubigeo_departamento'] ?? ''),
            $codigo,
            '00',
        );

        $this->nuevoCliente['provincia'] = $provincia['nombre'] ?? '';
        $this->nuevoCliente['ubigeo_distrito'] = '';
        $this->nuevoCliente['distrito'] = '';
        $this->limpiarErroresDeNuevoCliente();
    }

    public function updatedNuevoClienteUbigeoDistrito(string $codigo): void
    {
        $distrito = $this->ubigeo(
            (string) ($this->nuevoCliente['ubigeo_departamento'] ?? ''),
            (string) ($this->nuevoCliente['ubigeo_provincia'] ?? ''),
            $codigo,
        );

        $this->nuevoCliente['distrito'] = $distrito['nombre'] ?? '';
        $this->limpiarErroresDeNuevoCliente();
    }

    private function limpiarErroresDeNuevoCliente(): void
    {
        // Los selects solo actualizan dependencias; la validación completa ocurre al guardar.
        $this->resetErrorBag();
    }

    private function limpiarCamposSegunTipoPersona(bool $esPersonaJuridica): void
    {
        if ($esPersonaJuridica) {
            $this->nuevoCliente['nombres'] = '';
            $this->nuevoCliente['apellido_paterno'] = '';
            $this->nuevoCliente['apellido_materno'] = '';
            $this->nuevoCliente['estado_civil'] = '';
            $this->nuevoCliente['nacionalidad'] = '';
            $this->nuevoCliente['numero_hijos'] = 0;
            $this->nuevoCliente['fecha_nacimiento'] = '';
        } else {
            $this->nuevoCliente['razon_social'] = '';
            $this->nuevoCliente['estado_contribuyente'] = '';
            $this->nuevoCliente['condicion'] = '';
        }
    }

    public function formatearIngresoBruto(string $valor): void
    {
        $valor = trim($valor);

        if ($valor === '') {
            $this->nuevoCliente['ingreso_bruto'] = '';

            return;
        }

        $valor = preg_replace('/[^\d,\.]/', '', $valor) ?? '';
        $ultimaComa = strrpos($valor, ',');
        $ultimoPunto = strrpos($valor, '.');

        if ($ultimaComa !== false && $ultimoPunto !== false) {
            $valor = $ultimaComa > $ultimoPunto
                ? str_replace(',', '.', str_replace('.', '', $valor))
                : str_replace(',', '', $valor);
        } elseif ($ultimaComa !== false) {
            $valor = str_replace(',', '.', $valor);
        }

        $this->nuevoCliente['ingreso_bruto'] = 'S/ '.number_format((float) $valor, 2, '.', ',');

    }

    public function guardarNuevoCliente(): void
    {
        $reglas = [
            'nuevoCliente.codigo' => ['required', 'string', 'max:30'],
            'nuevoCliente.clase_persona' => ['required', 'in:Natural,Jurídica'],
            'nuevoCliente.tipo_persona' => ['required', 'in:Natural,Jurídica'],
            'nuevoCliente.tipo_documento' => ['required', 'string', 'max:20'],
            'nuevoCliente.documento' => ['required', 'string', 'max:30'],
            'nuevoCliente.nombres' => ['nullable', 'string', 'max:150'],
            'nuevoCliente.apellido_paterno' => ['nullable', 'string', 'max:100'],
            'nuevoCliente.apellido_materno' => ['nullable', 'string', 'max:100'],
            'nuevoCliente.razon_social' => ['nullable', 'string', 'max:200'],
            'nuevoCliente.departamento' => ['required', 'string', 'max:100'],
            'nuevoCliente.provincia' => ['required', 'string', 'max:100'],
            'nuevoCliente.distrito' => ['required', 'string', 'max:100'],
            'nuevoCliente.correo' => ['required', 'email', 'max:150'],
            'nuevoCliente.celular' => ['required', 'string', 'regex:/^\d+$/', 'max:30'],
            'nuevoCliente.fecha_nacimiento' => ['nullable', 'date'],
            'nuevoCliente.estado_civil' => ['nullable', 'string', 'max:30'],
            'nuevoCliente.nacionalidad' => ['nullable', 'string', 'max:100'],
            'nuevoCliente.numero_hijos' => ['nullable', 'integer', 'min:0', 'max:30'],
            'nuevoCliente.direccion' => ['required', 'string', 'max:500'],
        ];

        if (($this->nuevoCliente['tipo_documento'] ?? '') === 'DNI') {
            $reglas['nuevoCliente.documento'][] = 'digits:8';
            $reglas['nuevoCliente.nombres'][0] = 'required';
            $reglas['nuevoCliente.apellido_paterno'][0] = 'required';
            $reglas['nuevoCliente.apellido_materno'][0] = 'required';
        }

        if (($this->nuevoCliente['tipo_persona'] ?? '') === 'Natural') {
            $reglas['nuevoCliente.estado_civil'][0] = 'required';
            $reglas['nuevoCliente.nacionalidad'][0] = 'required';
            $reglas['nuevoCliente.fecha_nacimiento'][0] = 'required';
            $reglas['nuevoCliente.fecha_nacimiento'][] = 'before_or_equal:'.now()->subYears(18)->toDateString();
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
            'nuevoCliente.apellido_materno.required' => 'El apellido materno es obligatorio para un cliente con DNI.',
            'nuevoCliente.razon_social.required' => 'La razón social es obligatoria para un cliente con RUC.',
            'nuevoCliente.departamento.required' => 'El departamento es obligatorio.',
            'nuevoCliente.provincia.required' => 'La provincia es obligatoria.',
            'nuevoCliente.distrito.required' => 'El distrito es obligatorio.',
            'nuevoCliente.correo.required' => 'El correo es obligatorio.',
            'nuevoCliente.celular.required' => 'El celular es obligatorio.',
            'nuevoCliente.celular.regex' => 'El celular solo debe contener números.',
            'nuevoCliente.estado_civil.required' => 'El estado civil es obligatorio.',
            'nuevoCliente.nacionalidad.required' => 'La nacionalidad es obligatoria.',
            'nuevoCliente.fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'nuevoCliente.fecha_nacimiento.before_or_equal' => 'El cliente debe tener al menos 18 años.',
            'nuevoCliente.direccion.required' => 'La dirección es obligatoria.',
        ]);

        try {
            $cliente = app(RegistrarCliente::class)->ejecutar($this->nuevoCliente);
            $this->seleccionarCliente($cliente['documento']);
            $this->busquedaCliente = '';
            $this->cerrarModalCliente();
            Notification::make()->success()->title('Cliente registrado')->body('El cliente fue registrado correctamente.')->send();
        } catch (RuntimeException $exception) {
            $this->addError('nuevoCliente.documento', $exception->getMessage());
        }
    }

    public function seleccionarDistribucion(string $id): void
    {
        $distribucion = app(ObtenerDistribucion::class)->ejecutar($id);

        if (! $distribucion || ! EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->permiteVenta()) {
            $this->addError('distribucionId', 'El distribucion seleccionado ya no está disponible para venta.');

            return;
        }

        $this->distribucionId = $id;
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->montoInicial = 0;
        $this->cuotas = [];
        $this->cronogramaEnEdicion = false;
        $this->resetErrorBag('distribucionId');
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
        $this->busquedaVendedor = '';
        $this->resetErrorBag(['vendedorDocumento', 'vendedor', 'busquedaVendedor']);
    }

    public function buscarVendedor(): void
    {
        $criterio = trim($this->busquedaVendedor);

        if ($criterio === '') {
            $this->addError('busquedaVendedor', 'Ingresa el DNI o nombre del vendedor.');

            return;
        }

        $coincidencias = app(BuscarVendedores::class)->ejecutar($criterio);
        $normalizado = mb_strtolower($criterio);
        $coincidenciasExactas = array_values(array_filter($coincidencias, static fn (array $vendedor): bool =>
            $vendedor['documento'] === $criterio
            || mb_strtolower((string) $vendedor['nombre']) === $normalizado,
        ));

        $vendedor = count($coincidenciasExactas) === 1
            ? $coincidenciasExactas[0]
            : (count($coincidencias) === 1 ? $coincidencias[0] : null);

        if ($vendedor) {
            $this->seleccionarVendedor((string) $vendedor['documento']);

            return;
        }

        if ($coincidencias === []) {
            $this->addError('busquedaVendedor', 'No se encontraron vendedores con esa búsqueda.');
        }
    }

    public function updatedBusquedaVendedor(): void
    {
        // Una búsqueda nueva reemplaza al vendedor previo solo después de elegir un resultado.
        $this->resetErrorBag(['vendedorDocumento', 'vendedor', 'busquedaVendedor']);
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
        $this->busquedaTitular = '';
        $this->resetErrorBag(['documentoTitular', 'busquedaTitular']);
    }

    public function buscarTitular(): void
    {
        $criterio = trim($this->busquedaTitular);

        if ($criterio === '') {
            $this->addError('busquedaTitular', 'Ingresa el DNI o nombre del titular secundario.');

            return;
        }

        $coincidencias = app(BuscarClientes::class)->ejecutar($criterio);
        $normalizado = mb_strtolower($criterio);
        $coincidenciasExactas = array_values(array_filter($coincidencias, static fn (array $cliente): bool =>
            $cliente['documento'] === $criterio
            || mb_strtolower((string) $cliente['nombre']) === $normalizado,
        ));

        $cliente = count($coincidenciasExactas) === 1
            ? $coincidenciasExactas[0]
            : (count($coincidencias) === 1 ? $coincidencias[0] : null);

        if ($cliente) {
            $this->seleccionarTitular((string) $cliente['documento']);

            return;
        }

        if ($coincidencias === []) {
            $this->addError('busquedaTitular', 'No se encontraron clientes con esa búsqueda.');
        }
    }

    public function seleccionarTitular(string $documento): void
    {
        $cliente = app(ObtenerCliente::class)->ejecutar($documento);

        if (! $cliente) {
            $this->addError('busquedaTitular', 'No se encontró el cliente seleccionado.');

            return;
        }

        $this->documentoTitular = $cliente['documento'];
        // Elegir un resultado ya equivale a agregarlo: la tabla es la lista final de titulares.
        $this->agregarTitular();
    }

    public function updatedBusquedaTitular(): void
    {
        // Al iniciar una nueva búsqueda se exige elegir nuevamente el resultado antes de agregarlo.
        $this->documentoTitular = '';
        $this->resetErrorBag(['documentoTitular', 'busquedaTitular']);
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
        if (! $this->puedeFinanciar && $this->tipoPago !== 'contado') {
            $this->forzarPagoContado();

            return;
        }

        if ($this->tipoPago !== 'contado') {
            $this->numeroCuotas = null;
            $this->cuotas = [];
            $this->cronogramaEnEdicion = false;

            return;
        }

        $this->montoInicial = $this->importeVenta;
        $this->numeroCuotas = 0;
        $this->tasaAnual = 0;
        $this->gastosAdministrativos = 0;
        $this->cuotas = [];
        $this->cronogramaEnEdicion = false;
    }

    public function updatedDescuento(): void
    {
        if ($this->montoInicial > $this->importeVenta) {
            $this->montoInicial = $this->importeVenta;
        }
    }

    public function updatedMoneda(): void
    {
        $this->sincronizarMonedaConDistribucion();
    }

    public function updatedTipoCambio(): void
    {
        $this->sincronizarTipoCambioInformativo();
    }

    public function updatedCuotas(): void
    {
        $this->cronogramaEnEdicion = true;
    }

    public function avanzar(): void
    {
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->validate($this->reglasRegistro());
        $this->paso = 2;
        $this->cuotas = [];
        $this->cronogramaEnEdicion = false;
    }

    public function regresar(): void
    {
        $this->paso = 1;
    }

    public function calcularCuotas(): void
    {
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->validate($this->reglasCondiciones());

        if ($this->tipoPago === 'contado') {
            $this->cuotas = [];
            $this->cronogramaEnEdicion = false;

            return;
        }

        $this->cuotas = app(CalcularFinanciamiento::class)->ejecutar(
            $this->saldoFinanciar,
            $this->numeroCuotas,
            $this->tasaAnual,
            $this->gastosAdministrativos,
            $this->tipoInteres,
            $this->mesesDeGracia,
        );
        $this->cronogramaEnEdicion = false;
    }

    public function guardarYCalcularCuotas(): void
    {
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->validate($this->reglasCondiciones());
        $this->validate([
            'cuotas' => ['required', 'array', 'min:1'],
            'cuotas.*.fecha' => ['required', 'date'],
            'cuotas.*.cuota' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $this->cuotas = app(CalcularFinanciamiento::class)->recalcularDesdeCuotasEditadas(
                $this->saldoFinanciar,
                $this->tasaAnual,
                $this->gastosAdministrativos,
                $this->cuotas,
            );
            $this->cronogramaEnEdicion = false;
        } catch (DomainException $exception) {
            $this->addError('cuotas', $exception->getMessage());
        }
    }

    public function finalizarVenta(): void
    {
        $this->sincronizarMonedaConDistribucion();
        $this->sincronizarTipoCambioInformativo();
        $this->validate([...$this->reglasRegistro(), ...$this->reglasCondiciones()]);

        if ($this->tipoPago !== 'contado' && ($this->cronogramaEnEdicion || count($this->cuotas) !== $this->numeroCuotas)) {
            $this->addError('cuotas', 'Genera o guarda y calcula el cronograma antes de registrar la venta.');

            return;
        }

        try {
            $datosVenta = [
                'cliente' => $this->cliente,
                'documento' => $this->clienteDocumento,
                'correo' => $this->correo,
                'telefono' => $this->telefono,
                'tipo_pago' => $this->tipoPago,
                'medio_pago' => $this->medioPago,
                'medio_compra' => $this->medioCompra,
                'monto_inicial' => $this->montoInicial,
                'numero_cuotas' => $this->tipoPago === 'contado' ? 0 : $this->numeroCuotas,
                'tasa_anual' => $this->tipoPago === 'contado' ? 0 : $this->tasaAnual,
                'gastos_administrativos' => $this->tipoPago === 'contado' ? 0 : $this->gastosAdministrativos,
                'tipo_interes' => $this->tipoPago === 'contado' ? 'TEA' : $this->tipoInteres,
                'meses_gracia' => $this->tipoPago === 'contado' ? 0 : $this->mesesDeGracia,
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
            ];
            $venta = $this->modoEdicionVenta
                ? app(ActualizarVenta::class)->ejecutar((string) $this->distribucionId, $datosVenta)
                : app(RegistrarVenta::class)->ejecutar((string) $this->distribucionId, $datosVenta);

            $this->ventaRegistradaCodigo = $venta['codigo'];
            Notification::make()->success()->title('Venta registrada')->body("Operación {$venta['codigo']} registrada correctamente.")->send();
        } catch (DomainException $exception) {
            $this->addError('distribucionId', $exception->getMessage());
        }
    }

    #[Computed]
    public function distribucionSeleccionado(): ?array
    {
        return app(ObtenerDistribucion::class)->ejecutar($this->distribucionId);
    }

    #[Computed]
    public function puedeFinanciar(): bool
    {
        if ($this->modoEdicionVenta) {
            return true;
        }

        return EstadoDistribucion::tryFrom((string) ($this->distribucionSeleccionado['estado'] ?? '')) !== EstadoDistribucion::SeparadoCliente;
    }

    private function forzarPagoContado(): void
    {
        $this->tipoPago = 'contado';
        $this->medioPago = 'Total acumulado';
        $this->montoInicial = $this->importeVenta;
        $this->numeroCuotas = 0;
        $this->tasaAnual = 0;
        $this->gastosAdministrativos = 0;
        $this->cuotas = [];
        $this->cronogramaEnEdicion = false;
    }

    private function cargarVentaExistente(): void
    {
        $venta = app(ObtenerVentaPorDistribucion::class)->ejecutar((string) $this->distribucionId);

        if (! $venta) {
            return;
        }

        $this->clienteDocumento = (string) ($venta['documento'] ?? '');
        $this->cliente = (string) ($venta['cliente'] ?? '');
        $this->correo = (string) ($venta['correo'] ?? '');
        $this->telefono = (string) ($venta['telefono'] ?? '');
        $this->vendedorDocumento = (string) ($venta['vendedor_documento'] ?? '');
        $this->vendedor = (string) ($venta['vendedor'] ?? '');
        $this->titulares = is_array($venta['titulares'] ?? null) ? $venta['titulares'] : [];
        $this->situacion = (string) ($venta['situacion'] ?? $this->situacion);
        $this->glosa = (string) ($venta['glosa'] ?? '');
        $this->fechaVenta = (string) ($venta['fecha_venta'] ?? $this->fechaVenta);
        $this->tipoContrato = 'Contrato';
        $this->tipoPago = (string) ($venta['tipo_pago'] ?? $this->tipoPago);
        $this->medioPago = (string) ($venta['medio_pago'] ?? $this->medioPago);
        $this->medioCompra = (string) ($venta['medio_compra'] ?? $this->medioCompra);
        $this->descuento = (float) ($venta['descuento'] ?? 0);
        $this->montoInicial = (float) ($venta['monto_inicial'] ?? 0);
        $this->numeroCuotas = $this->tipoPago === 'financiado' ? (int) ($venta['numero_cuotas'] ?? 0) : 0;
        $this->tasaAnual = (float) ($venta['tasa_anual'] ?? 0);
        $this->gastosAdministrativos = (float) ($venta['gastos_administrativos'] ?? 0);
        $this->tipoInteres = (string) ($venta['tipo_interes'] ?? $this->tipoInteres);
        $this->mesesDeGracia = (int) ($venta['meses_gracia'] ?? $this->mesesDeGracia);
        $this->cuotas = is_array($venta['cronograma'] ?? null) ? $venta['cronograma'] : [];
        $this->cronogramaEnEdicion = false;
    }

    private function sincronizarMonedaConDistribucion(): void
    {
        $moneda = (string) ($this->distribucionSeleccionado['moneda'] ?? 'USD');

        $this->moneda = in_array($moneda, ['USD', 'PEN'], true) ? $moneda : 'USD';
    }

    private function sincronizarTipoCambioInformativo(): void
    {
        $this->tipoCambio = 3.5;
    }

    private function aplicarParametrosFinancieros(): void
    {
        $proyecto = (string) ($this->distribucionSeleccionado['proyecto'] ?? '');
        $parametros = app(ObtenerParametrosFinancieros::class)->ejecutar($proyecto);

        // Inicializa la venta con los valores del proyecto sin impedir futuras reglas de autorización para modificarlos.
        $this->tasaAnual = (float) ($parametros['tea'] ?? $this->tasaAnual);
        $this->gastosAdministrativos = (float) ($parametros['gastos_administrativos'] ?? $this->gastosAdministrativos);
        $this->tipoInteres = (string) ($parametros['tipo_interes'] ?? $this->tipoInteres);
        $this->mesesDeGracia = (int) ($parametros['meses_de_gracia'] ?? $this->mesesDeGracia);
    }

    #[Computed]
    public function clientesEncontrados(): array
    {
        return app(BuscarClientes::class)->ejecutar($this->busquedaCliente);
    }

    /** @return list<array{documento: string, nombre: string, telefono: string, correo: string}> */
    #[Computed]
    public function titularesEncontrados(): array
    {
        return filled($this->busquedaTitular)
            ? app(BuscarClientes::class)->ejecutar($this->busquedaTitular)
            : [];
    }

    /** @return array{documento: string, nombre: string, telefono: string, correo: string}|null */
    #[Computed]
    public function titularSeleccionado(): ?array
    {
        return filled($this->documentoTitular)
            ? app(ObtenerCliente::class)->ejecutar($this->documentoTitular)
            : null;
    }

    #[Computed]
    public function distribucionesEncontrados(): array
    {
        return array_values(array_filter(
            app(BuscarDistribuciones::class)->ejecutar(['busqueda' => $this->busquedaDistribucion]),
            static fn (array $distribucion): bool => EstadoDistribucion::desdeEtiqueta((string) $distribucion['estado'])->permiteVenta(),
        ));
    }

    /** @return list<array{documento: string, nombre: string}> */
    #[Computed]
    public function vendedoresEncontrados(): array
    {
        return filled($this->busquedaVendedor)
            ? app(BuscarVendedores::class)->ejecutar($this->busquedaVendedor)
            : [];
    }

    /** @return array<string, list<string>> */
    #[Computed]
    public function nacionalidades(): array
    {
        return [
            'Nacionalidades de América' => [
                'Antiguana y barbudense', 'Argentina', 'Bahameña', 'Barbadense', 'Beliceña', 'Boliviana', 'Brasileña', 'Canadiense', 'Chilena', 'Colombiana', 'Costarricense', 'Cubana', 'Dominicana', 'Ecuatoriana', 'Estadounidense', 'Granadina', 'Guatemalteca', 'Guyanesa', 'Haitiana', 'Hondureña', 'Jamaicana', 'Mexicana', 'Nicaragüense', 'Panameña', 'Paraguaya', 'Peruana', 'Salvadoreña', 'Sancristobaleña', 'Santalucense', 'Surinamesa', 'Trinitense', 'Uruguaya', 'Venezolana', 'Vicentina',
            ],
            'Nacionalidades de Europa' => [
                'Albanesa', 'Alemana', 'Andorrana', 'Austriaca', 'Belga', 'Bielorrusa', 'Bosnia y herzegovina', 'Británica', 'Búlgara', 'Chipriota', 'Croata', 'Danesa', 'Eslovaca', 'Eslovena', 'Española', 'Estonia', 'Finlandesa', 'Francesa', 'Griega', 'Húngara', 'Irlandesa', 'Islandesa', 'Italiana', 'Kosovar', 'Letona', 'Liechtensteiniana', 'Lituana', 'Luxemburguesa', 'Macedonia del Norte', 'Maltesa', 'Moldava', 'Monegasca', 'Montenegrina', 'Neerlandesa', 'Noruega', 'Polaca', 'Portuguesa', 'Rumena', 'Rusa', 'Sanmarinense', 'Serbia', 'Sueca', 'Suiza', 'Ucraniana', 'Vaticana',
            ],
        ];
    }

    /** @return list<array{codigo: string, nombre: string}> */
    #[Computed]
    public function departamentosPeru(): array
    {
        return $this->indiceUbigeo()['departamentos'];
    }

    /** @return list<array{codigo: string, nombre: string}> */
    #[Computed]
    public function provinciasPeru(): array
    {
        $departamento = (string) ($this->nuevoCliente['ubigeo_departamento'] ?? '');

        return $departamento === ''
            ? []
            : ($this->indiceUbigeo()['provincias'][$departamento] ?? []);
    }

    /** @return list<array{codigo: string, nombre: string}> */
    #[Computed]
    public function distritosPeru(): array
    {
        $departamento = (string) ($this->nuevoCliente['ubigeo_departamento'] ?? '');
        $provincia = (string) ($this->nuevoCliente['ubigeo_provincia'] ?? '');

        return $departamento === '' || $provincia === ''
            ? []
            : ($this->indiceUbigeo()['distritos'][$departamento.':'.$provincia] ?? []);
    }

    /** @return array{departamento: string, provincia: string, distrito: string, nombre: string}|null */
    private function ubigeo(string $departamento, string $provincia, string $distrito): ?array
    {
        return $this->indiceUbigeo()['por_codigo'][$departamento.':'.$provincia.':'.$distrito] ?? null;
    }

    /** @return array{departamentos: list<array{codigo: string, nombre: string}>, provincias: array<string, list<array{codigo: string, nombre: string}>>, distritos: array<string, list<array{codigo: string, nombre: string}>>, por_codigo: array<string, array{departamento: string, provincia: string, distrito: string, nombre: string}>} */
    private function indiceUbigeo(): array
    {
        return Cache::rememberForever(self::UBIGEOS_CACHE_KEY, function (): array {
            $contenido = file_get_contents(resource_path('datos/ubigeos-peru.json'));

            if ($contenido === false) {
                throw new RuntimeException('No se pudo leer el catálogo de ubigeos.');
            }

            $registros = json_decode($contenido, true, flags: JSON_THROW_ON_ERROR);
            $departamentos = [];
            $provincias = [];
            $distritos = [];
            $porCodigo = [];

            // El catálogo no cambia durante una venta, así que se prepara una sola vez.
            foreach ($registros as $ubigeo) {
                $departamento = (string) $ubigeo['departamento'];
                $provincia = (string) $ubigeo['provincia'];
                $distrito = (string) $ubigeo['distrito'];
                $opcion = ['codigo' => $distrito, 'nombre' => (string) $ubigeo['nombre']];

                $clave = $departamento.':'.$provincia.':'.$distrito;

                // Hay filas repetidas en la fuente; se conserva la primera, como hacía la búsqueda anterior.
                $porCodigo[$clave] ??= [
                    'departamento' => $departamento,
                    'provincia' => $provincia,
                    'distrito' => $distrito,
                    'nombre' => (string) $ubigeo['nombre'],
                ];

                if ($provincia === '00' && $distrito === '00') {
                    $departamentos[$departamento] ??= ['codigo' => $departamento, 'nombre' => (string) $ubigeo['nombre']];

                    continue;
                }

                if ($distrito === '00') {
                    $provincias[$departamento][$provincia] ??= ['codigo' => $provincia, 'nombre' => (string) $ubigeo['nombre']];

                    continue;
                }

                $opcion['codigo'] = $distrito;
                $distritos[$departamento.':'.$provincia][$distrito] ??= $opcion;
            }

            $ordenar = static function (array $opciones): array {
                $opciones = array_values($opciones);
                usort($opciones, static fn (array $a, array $b): int => strnatcasecmp($a['nombre'], $b['nombre']));

                return $opciones;
            };

            foreach ($provincias as $codigo => $opciones) {
                $provincias[$codigo] = $ordenar($opciones);
            }

            foreach ($distritos as $clave => $opciones) {
                $distritos[$clave] = $ordenar($opciones);
            }

            return [
                'departamentos' => $ordenar($departamentos),
                'provincias' => $provincias,
                'distritos' => $distritos,
                'por_codigo' => $porCodigo,
            ];
        });
    }

    #[Computed]
    public function importeVenta(): float
    {
        $precio = (float) ($this->distribucionSeleccionado['precioFinal'] ?? 0);

        return round($precio * (1 - min(max($this->descuento, 0), 100) / 100), 2);
    }

    #[Computed]
    public function importeDescuento(): float
    {
        $precio = (float) ($this->distribucionSeleccionado['precioFinal'] ?? 0);

        return round($precio - $this->importeVenta, 2);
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
    public function totalAmortizacion(): float
    {
        return round(collect($this->cuotas)->sum('amortizacion'), 2);
    }

    #[Computed]
    public function totalFinanciado(): float
    {
        return round(collect($this->cuotas)->sum('cuota'), 2);
    }

    #[Computed]
    public function tasaMensual(): float
    {
        if ($this->tipoPago !== 'financiado' || $this->tasaAnual <= 0) {
            return 0;
        }

        return (pow(1 + ($this->tasaAnual / 100), 1 / 12) - 1) * 100;
    }

    #[Computed]
    public function totalOperacion(): float
    {
        return round(
            $this->tipoPago === 'contado'
                ? $this->importeVenta
                : $this->montoInicial + $this->totalFinanciado,
            2,
        );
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
            'tipoContrato' => ['required', 'in:Contrato'],
            'medioPago' => ['required', 'in:Efectivo,Transferencia,Cheque,Total acumulado'],
            'medioCompra' => ['required', 'in:Lead,Facebook,Instagram,Referido,Otro'],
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
