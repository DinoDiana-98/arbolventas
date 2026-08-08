<?php

namespace Tests\Feature\Distribuciones;

use App\Filament\Pages\NuevaVenta;
use App\Modules\Clientes\Aplicacion\BuscarClientes;
use App\Modules\Clientes\Aplicacion\RegistrarCliente;
use App\Modules\Comercial\Aplicacion\BuscarVendedores;
use App\Modules\Distribuciones\Aplicacion\BuscarDistribuciones;
use App\Modules\Distribuciones\Aplicacion\ObtenerCatalogosDeDistribuciones;
use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Ventas\Aplicacion\CalcularFinanciamiento;
use App\Modules\Ventas\Aplicacion\ActualizarVenta;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class FlujoDeVentaJsonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(storage_path('app/demostracion'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/demostracion'));

        parent::tearDown();
    }

    public function test_busca_distribuciones_y_registra_una_venta_persistente_en_json(): void
    {
        $distribuciones = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'AS-N-A1-01']);
        $this->assertCount(1, $distribuciones);

        $venta = app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Maria Demo',
            'documento' => '12345678',
            'correo' => 'maria@example.test',
            'telefono' => '999999999',
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
            'vendedor' => 'Administrador General',
            'vendedor_documento' => '99999999',
            'descuento' => 0,
            'glosa' => 'Cliente solicita contrato digital.',
        ]);

        $distribucion = app(ObtenerDistribucion::class)->ejecutar('AS-N-A1-01');

        $this->assertSame('Vendido', $distribucion['estado']);
        $this->assertSame('Maria Demo', $distribucion['cliente']);
        $this->assertStringContainsString($venta['codigo'], $distribucion['glosa']);
        $this->assertStringContainsString('Cliente: Maria Demo (12345678)', $distribucion['glosa']);
        $this->assertStringContainsString('Cliente solicita contrato digital.', $distribucion['glosa']);
        $this->assertFileExists(storage_path('app/demostracion/ventas.json'));
        $this->assertMatchesRegularExpression('/^VTA-\d{8}-\d{6}$/', $venta['codigo']);
        $this->assertSame(58000.0, $venta['precio_venta']);

        $this->expectException(DomainException::class);

        app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Segundo intento',
            'documento' => '87654321',
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);
    }

    public function test_actualiza_una_venta_registrada_y_permite_financiarla(): void
    {
        $venta = app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Maria Demo',
            'documento' => '12345678',
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);
        $cronograma = app(CalcularFinanciamiento::class)->ejecutar(48000, 2, 0);

        $actualizada = app(ActualizarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Maria Demo',
            'documento' => '12345678',
            'tipo_pago' => 'financiado',
            'monto_inicial' => 10000,
            'numero_cuotas' => 2,
            'tasa_anual' => 0,
            'gastos_administrativos' => 0,
            'cronograma' => $cronograma,
        ]);

        $this->assertSame($venta['codigo'], $actualizada['codigo']);
        $this->assertSame('financiado', $actualizada['tipo_pago']);
        $this->assertCount(2, $actualizada['cronograma']);
        $this->assertSame('Vendido', app(ObtenerDistribucion::class)->ejecutar('AS-N-A1-01')['estado']);
    }

    public function test_no_permite_cambiar_el_titular_de_una_venta_registrada(): void
    {
        // Primero registra una venta válida con el titular inicial.
        app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Maria Demo',
            'documento' => '12345678',
            'titulares' => [['nombre' => 'Maria Demo', 'documento' => '12345678']],
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);

        // Después comprueba que la edición comercial no pueda reemplazarlo por otra persona.
        $this->expectException(DomainException::class);

        app(ActualizarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Otro Titular',
            'documento' => '87654321',
            'titulares' => [['nombre' => 'Otro Titular', 'documento' => '87654321']],
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);
    }

    public function test_consulta_clientes_y_vendedores_desde_las_fuentes_json_del_modulo(): void
    {
        $clientes = app(BuscarClientes::class)->ejecutar('María');
        $vendedores = app(BuscarVendedores::class)->ejecutar('Administrador');

        $this->assertCount(1, $clientes);
        $this->assertSame('45123456', $clientes[0]['documento']);
        $this->assertCount(1, $vendedores);
        $this->assertSame('99999999', $vendedores[0]['documento']);
    }

    public function test_guarda_los_clientes_nuevos_en_el_json_de_datos_de_demostracion(): void
    {
        app(RegistrarCliente::class)->ejecutar([
            'documento' => '70809010',
            'nombres' => 'Cliente',
            'apellido_paterno' => 'Persistente',
            'telefono' => '999999999',
            'correo' => 'cliente.persistente@example.test',
        ]);

        $cliente = app(BuscarClientes::class)->ejecutar('70809010');

        $this->assertFileExists(storage_path('app/demostracion/clientes.json'));
        $this->assertCount(1, $cliente);
        $this->assertSame('Cliente Persistente', $cliente[0]['nombre']);
    }

    public function test_los_selects_del_cliente_no_muestran_errores_hasta_guardar_de_nuevo(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-01']);

        Livewire::test(NuevaVenta::class)
            ->call('abrirModalCliente')
            ->call('guardarNuevoCliente')
            ->assertHasErrors('nuevoCliente.documento')
            ->set('nuevoCliente.ubigeo_departamento', '01')
            ->assertHasNoErrors()
            ->assertSet('nuevoCliente.departamento', 'Amazonas');
    }

    public function test_busca_y_selecciona_vendedor_y_titular_desde_los_json(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-01']);

        Livewire::test(NuevaVenta::class)
            ->set('busquedaVendedor', 'carlos ramirez')
            ->call('buscarVendedor')
            ->assertSet('vendedorDocumento', '87654321')
            ->assertSet('vendedor', 'Carlos Ramírez')
            ->set('busquedaTitular', 'carlos ramirez torres')
            ->call('buscarTitular')
            ->assertCount('titulares', 1);
    }

    public function test_la_moneda_de_venta_se_mantiene_igual_a_la_del_distribucion(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-01']);

        Livewire::test(NuevaVenta::class)
            ->assertSet('moneda', 'USD')
            ->set('moneda', 'PEN')
            ->assertSet('moneda', 'USD');
    }

    public function test_la_moneda_de_venta_se_mantiene_en_soles_cuando_el_distribucion_esta_cotizado_en_pen(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-07']);

        Livewire::test(NuevaVenta::class)
            ->assertSet('moneda', 'PEN')
            ->set('moneda', 'USD')
            ->assertSet('moneda', 'PEN');
    }

    public function test_el_cronograma_recalcula_el_saldo_a_partir_de_las_cuotas_editadas(): void
    {
        $calculadora = app(CalcularFinanciamiento::class);
        $cronograma = $calculadora->ejecutar(10000, 3, 0);
        $cronograma[0]['cuota'] = 4000;

        $recalculado = $calculadora->recalcularDesdeCuotasEditadas(10000, 0, 0, $cronograma);

        $this->assertSame(4000.0, $recalculado[0]['cuota']);
        $this->assertSame(6000.0, $recalculado[0]['saldo']);
        $this->assertSame(0.0, $recalculado[2]['saldo']);
        $this->assertSame(2666.67, $recalculado[2]['cuota']);
    }

    public function test_la_configuracion_de_cuotas_inicia_sin_un_numero_predefinido(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-01']);

        Livewire::test(NuevaVenta::class)
            ->assertSet('numeroCuotas', null)
            ->assertSet('cuotas', []);
    }

    public function test_el_resumen_detalla_los_calculos_de_la_operacion_financiada(): void
    {
        session(['ventas.distribucion_en_proceso' => 'AS-N-A1-01']);

        Livewire::test(NuevaVenta::class)
            ->set('descuento', 10)
            ->set('montoInicial', 5000)
            ->set('numeroCuotas', 12)
            ->set('tasaAnual', 12)
            ->set('gastosAdministrativos', 150)
            ->call('calcularCuotas')
            ->assertSee('Precio base de la distribución')
            ->assertSee('Descuento aplicado')
            ->assertSee('Saldo a financiar')
            ->assertSee('Tasa efectiva mensual')
            ->assertSee('Gastos administrativos')
            ->assertSee('Amortización de capital')
            ->assertSee('Intereses calculados')
            ->assertSee('Total de cuotas')
            ->assertSee('Total de la operación');
    }

    public function test_todas_las_combinaciones_de_filtros_tienen_distribuciones_de_demostracion(): void
    {
        $catalogos = app(ObtenerCatalogosDeDistribuciones::class)->ejecutar();

        $this->assertSame(['1', '2'], $catalogos['niveles']);

        foreach (array_keys($catalogos['proyectos']) as $proyecto) {
            foreach (array_keys($catalogos['zonas']) as $zona) {
                foreach ($catalogos['bloques'] as $bloque) {
                    foreach ($catalogos['niveles'] as $nivel) {
                        $distribuciones = app(BuscarDistribuciones::class)->ejecutar(compact('proyecto', 'zona', 'bloque', 'nivel'));

                        $this->assertGreaterThanOrEqual(6, count($distribuciones), "Sin distribuciones para {$proyecto} / {$zona} / {$bloque} / {$nivel}");
                    }
                }
            }
        }
    }

    public function test_muestra_un_contrato_imprimible_para_una_venta_registrada(): void
    {
        $venta = app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Cliente Contrato',
            'documento' => '12345678',
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);

        $this->get(route('contratos.imprimir', ['venta' => $venta['codigo']]))
            ->assertOk()
            ->assertSee($venta['codigo'])
            ->assertSee('Cliente Contrato')
            ->assertSee('Contrato de compraventa')
            ->assertSee('Modelo de origen C#');
    }
}
