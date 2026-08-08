<?php

namespace Tests\Feature\Distribuciones;

use App\Filament\Pages\ArbolDeVentas;
use App\Filament\Pages\NuevaVenta;
use App\Modules\Distribuciones\Aplicacion\ActualizarDistribucion;
use App\Modules\Distribuciones\Aplicacion\BuscarDistribuciones;
use App\Modules\Distribuciones\Aplicacion\CambiarEstadoDeDistribucion;
use App\Modules\Distribuciones\Aplicacion\ObtenerDistribucion;
use App\Modules\Distribuciones\Dominio\EstadoDistribucion;
use App\Modules\Ventas\Aplicacion\ObtenerVentaPorDistribucion;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class CambioEstadoDeDistribucionTest extends TestCase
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

    public function test_el_arbol_exige_motivo_para_separado_empresa_y_lo_guarda_en_la_glosa(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->set('proyecto', 'altavista')
            ->set('zona', 'norte')
            ->set('bloque', 'A')
            ->set('nivel', '1')
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertDontSee('Cambiar estado del distribucion')
            ->call('activarEdicion')
            ->assertSee('Cambiar estado del distribucion')
            ->set('estadoDestino', EstadoDistribucion::SeparadoEmpresa->value)
            ->call('guardarEdicion')
            ->assertHasErrors('formularioDistribucion.glosa')
            ->set('formularioDistribucion.glosa', 'Reserva para uso interno de la empresa.')
            ->call('guardarEdicion')
            ->assertSet('confirmacionCambioEstadoAbierta', true)
            ->assertSee('CONFIRMAR CAMBIO')
            ->call('confirmarCambioEstado')
            ->assertHasNoErrors();

        $distribucion = app(ObtenerDistribucion::class)->ejecutar('AS-N-A1-01');

        $this->assertSame(EstadoDistribucion::SeparadoEmpresa->value, $distribucion['estado']);
        $this->assertSame('Reserva para uso interno de la empresa.', $distribucion['glosa']);
    }

    public function test_las_transiciones_permitidas_llegan_a_vendido_y_entregado(): void
    {
        foreach ([
            EstadoDistribucion::SeparadoEmpresa,
            EstadoDistribucion::SeparadoCliente,
            EstadoDistribucion::SeparadoWeb,
            EstadoDistribucion::OtrosUsos,
        ] as $estado) {
            $this->assertTrue($estado->puedeCambiarA(EstadoDistribucion::Vendido));
        }

        foreach ([EstadoDistribucion::SeparadoEmpresa, EstadoDistribucion::SeparadoWeb, EstadoDistribucion::OtrosUsos] as $estado) {
            $this->assertTrue($estado->puedeCambiarA(EstadoDistribucion::Libre));
        }

        $this->assertFalse(EstadoDistribucion::SeparadoCliente->puedeCambiarA(EstadoDistribucion::Libre));
        $this->assertSame([], EstadoDistribucion::Crm->transicionesPermitidas());
        $this->assertFalse(EstadoDistribucion::Libre->puedeCambiarA(EstadoDistribucion::Crm));

        $cambiarEstado = app(CambiarEstadoDeDistribucion::class);

        $cambiarEstado->ejecutar('AS-N-A1-01', EstadoDistribucion::Vendido);
        $cambiarEstado->ejecutar('AS-N-A1-01', EstadoDistribucion::Entregado);

        $this->assertSame(EstadoDistribucion::Entregado->value, app(ObtenerDistribucion::class)->ejecutar('AS-N-A1-01')['estado']);
    }

    public function test_la_edicion_del_distribucion_se_guarda_en_el_json(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->call('activarEdicion')
            ->set('formularioDistribucion.cliente', 'Cliente actualizado')
            ->set('formularioDistribucion.glosa', 'Dato actualizado desde el Árbol de Ventas.')
            ->call('guardarEdicion')
            ->assertHasNoErrors();

        $distribucion = app(ObtenerDistribucion::class)->ejecutar('AS-N-A1-01');

        $this->assertSame('Cliente actualizado', $distribucion['cliente']);
        $this->assertSame('Dato actualizado desde el Árbol de Ventas.', $distribucion['glosa']);
    }

    public function test_un_distribucion_libre_muestra_el_boton_editar_estado(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertSee('EDITAR ESTADO')
            ->assertDontSee('EDITAR VENTA')
            ->call('activarEdicion')
            ->assertSet('modoEdicion', true);
    }

    public function test_un_distribucion_entregado_muestra_la_edicion_bloqueada_y_no_la_activa(): void
    {
        $cambiarEstado = app(CambiarEstadoDeDistribucion::class);
        $cambiarEstado->ejecutar('AS-N-A1-01', EstadoDistribucion::Vendido);
        $cambiarEstado->ejecutar('AS-N-A1-01', EstadoDistribucion::Entregado);

        Livewire::test(ArbolDeVentas::class)
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertSee('EDITAR VENTA')
            ->assertDontSeeHtml('wire:click="activarEdicion"')
            ->call('activarEdicion')
            ->assertSet('modoEdicion', false);
    }

    public function test_busca_por_codigo_nombre_o_dni_y_muestra_los_datos_del_cliente_del_distribucion_seleccionado(): void
    {
        app(CambiarEstadoDeDistribucion::class)->ejecutar('AS-N-A1-01', EstadoDistribucion::SeparadoCliente);
        app(ActualizarDistribucion::class)->ejecutar('AS-N-A1-01', [
            'cliente' => '',
            'cliente_documento' => '45123456',
        ]);

        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'AS-N-A1-01']));
        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'maria']));
        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'maria fernandez']));
        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'fernandez']));
        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'salazar']));
        $this->assertCount(1, app(BuscarDistribuciones::class)->ejecutar(['busqueda' => '45123456']));

        Livewire::test(ArbolDeVentas::class)
            ->set('proyecto', 'filtro-no-relacionado')
            ->set('busqueda', '45123456')
            ->assertSee('AS-N-A1-01')
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertSee('DATOS DEL CLIENTE')
            ->assertSee('45123456')
            ->assertSee('María Fernández Salazar');
    }

    public function test_busca_por_prefijo_de_codigo_y_por_fragmento_numerico_del_distribucion(): void
    {
        $porPrefijo = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'AS']);
        $porNumero = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => '04']);
        $porZona = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'N']);
        $porBloqueNivel = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'B1']);
        $porTextoInterno = app(BuscarDistribuciones::class)->ejecutar(['busqueda' => 'ra']);

        $this->assertNotEmpty($porPrefijo);
        $this->assertNotEmpty($porNumero);
        $this->assertNotEmpty($porZona);
        $this->assertNotEmpty($porBloqueNivel);
        $this->assertTrue(collect($porPrefijo)->every(fn (array $distribucion): bool => str_starts_with($distribucion['id'], 'AS')));
        $this->assertTrue(collect($porNumero)->every(fn (array $distribucion): bool => str_contains($distribucion['id'], '04')));
        $this->assertTrue(collect($porZona)->every(fn (array $distribucion): bool => str_contains($distribucion['id'], '-N-')));
        $this->assertTrue(collect($porBloqueNivel)->every(fn (array $distribucion): bool => str_contains($distribucion['id'], '-B1-')));
        $this->assertFalse(collect($porTextoInterno)->contains('id', 'AS-N-A1-04'));
    }

    public function test_seleccionar_un_distribucion_sincroniza_los_filtros_con_su_ubicacion(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->set('busqueda', 'AS-N-A1-04')
            ->call('seleccionarDistribucion', 'AS-N-A1-04')
            ->assertSet('proyecto', 'altavista')
            ->assertSet('zona', 'norte')
            ->assertSet('bloque', 'A')
            ->assertSet('nivel', '1')
            ->assertSet('busqueda', '')
            ->assertSet('distribucionSeleccionadoId', 'AS-N-A1-04');
    }

    public function test_el_boton_venta_inicia_el_proceso_con_el_distribucion_seleccionado(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertSee('VENTA')
            ->call('abrirVenta')
            ->assertRedirect(NuevaVenta::getUrl());

        $this->assertSame('AS-N-A1-01', session('ventas.distribucion_en_proceso'));
    }

    public function test_crm_y_separaciones_empresa_y_web_pueden_iniciar_una_venta(): void
    {
        foreach (['AS-N-A1-02', 'AS-N-A1-03', 'AS-N-A1-06'] as $distribucionId) {
            Livewire::test(ArbolDeVentas::class)
                ->call('seleccionarDistribucion', $distribucionId)
                ->assertSee('VENTA')
                ->call('abrirVenta')
                ->assertRedirect(NuevaVenta::getUrl());

            $this->assertSame($distribucionId, session('ventas.distribucion_en_proceso'));
        }
    }

    public function test_separado_cliente_solo_puede_registrar_venta_al_contado_y_con_total_acumulado(): void
    {
        app(CambiarEstadoDeDistribucion::class)->ejecutar('AS-N-A1-01', EstadoDistribucion::SeparadoCliente);

        $this->assertTrue(EstadoDistribucion::SeparadoCliente->permiteVenta());

        try {
            app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
                'cliente' => 'María Demo',
                'documento' => '45123456',
                'tipo_pago' => 'financiado',
                'medio_pago' => 'Transferencia',
                'monto_inicial' => 1000,
            ]);
            $this->fail('Una separación de cliente no debe aceptar una condición de pago distinta.');
        } catch (DomainException $exception) {
            $this->assertSame('Una venta desde Separado Cliente debe registrarse al contado con tipo de pago Total acumulado.', $exception->getMessage());
        }

        $venta = app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'María Demo',
            'documento' => '45123456',
            'tipo_pago' => 'contado',
            'medio_pago' => 'Total acumulado',
            'medio_compra' => 'Facebook',
            'tipo_contrato' => 'Reserva',
            'monto_inicial' => 58000,
        ]);

        $this->assertSame('Contrato', $venta['tipo_contrato']);
        $this->assertSame('Total acumulado', $venta['medio_pago']);
        $this->assertSame('Facebook', $venta['medio_compra']);
    }

    public function test_editar_venta_abre_el_proceso_y_permite_financiar(): void
    {
        app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'María Demo',
            'documento' => '45123456',
            'tipo_pago' => 'contado',
            'monto_inicial' => 58000,
        ]);

        Livewire::test(ArbolDeVentas::class)
            ->call('seleccionarDistribucion', 'AS-N-A1-01')
            ->assertSee('EDITAR VENTA')
            ->call('editarVenta')
            ->assertRedirect(NuevaVenta::getUrl());

        Livewire::test(NuevaVenta::class)
            ->assertSet('modoEdicionVenta', true)
            ->assertSet('paso', 1)
            ->set('tipoPago', 'financiado')
            ->assertSet('tipoPago', 'financiado');
    }

    public function test_la_pantalla_de_venta_regresa_al_arbol_si_no_se_inicio_desde_un_distribucion(): void
    {
        session()->forget('ventas.distribucion_en_proceso');

        Livewire::test(NuevaVenta::class)
            ->assertRedirect(ArbolDeVentas::getUrl());
    }

    public function test_no_permite_saltar_de_libre_a_entregado(): void
    {
        $this->expectException(DomainException::class);

        app(CambiarEstadoDeDistribucion::class)->ejecutar('AS-N-A1-01', EstadoDistribucion::Entregado);
    }
}
