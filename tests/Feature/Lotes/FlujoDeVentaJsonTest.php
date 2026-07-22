<?php

namespace Tests\Feature\Lotes;

use App\Modules\Clientes\Aplicacion\BuscarClientes;
use App\Modules\Comercial\Aplicacion\BuscarVendedores;
use App\Modules\Lotes\Aplicacion\BuscarLotes;
use App\Modules\Lotes\Aplicacion\ObtenerCatalogosDeLotes;
use App\Modules\Lotes\Aplicacion\ObtenerLote;
use App\Modules\Ventas\Aplicacion\RegistrarVenta;
use DomainException;
use Illuminate\Support\Facades\File;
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

    public function test_busca_lotes_y_registra_una_venta_persistente_en_json(): void
    {
        $lotes = app(BuscarLotes::class)->ejecutar(['busqueda' => 'AS-N-A1-01']);
        $this->assertCount(1, $lotes);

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
        ]);

        $lote = app(ObtenerLote::class)->ejecutar('AS-N-A1-01');

        $this->assertSame('Vendido', $lote['estado']);
        $this->assertSame('Maria Demo', $lote['cliente']);
        $this->assertFileExists(storage_path('app/demostracion/ventas.json'));
        $this->assertStringStartsWith('VTA-', $venta['codigo']);
        $this->assertSame(58000.0, $venta['precio_venta']);

        $this->expectException(DomainException::class);

        app(RegistrarVenta::class)->ejecutar('AS-N-A1-01', [
            'cliente' => 'Segundo intento',
            'documento' => '87654321',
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

    public function test_todas_las_combinaciones_de_filtros_tienen_lotes_de_demostracion(): void
    {
        $catalogos = app(ObtenerCatalogosDeLotes::class)->ejecutar();

        $this->assertSame(['1', '2'], $catalogos['niveles']);

        foreach (array_keys($catalogos['proyectos']) as $proyecto) {
            foreach (array_keys($catalogos['zonas']) as $zona) {
                foreach ($catalogos['bloques'] as $bloque) {
                    foreach ($catalogos['niveles'] as $nivel) {
                        $lotes = app(BuscarLotes::class)->ejecutar(compact('proyecto', 'zona', 'bloque', 'nivel'));

                        $this->assertCount(6, $lotes, "Sin lotes para {$proyecto} / {$zona} / {$bloque} / {$nivel}");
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
            ->assertSee('Cliente Contrato');
    }
}
