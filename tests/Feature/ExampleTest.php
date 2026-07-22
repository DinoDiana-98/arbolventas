<?php

namespace Tests\Feature;

use App\Filament\Pages\ArbolDeVentas;
use App\Filament\Pages\NuevaVenta;
// use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_la_raiz_redirige_al_arbol_de_ventas(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(ArbolDeVentas::getUrl());
    }

    public function test_el_arbol_de_ventas_se_renderiza_en_el_entorno_de_demostracion(): void
    {
        $this->get(ArbolDeVentas::getUrl())
            ->assertOk()
            ->assertSee('VISTA DE PLANTA')
            ->assertSee('Selecciona un proyecto')
            ->assertSee('Completa el nivel para realizar la consulta de lotes.')
            ->assertSee('Consultando disponibilidad de lotes…');
    }

    public function test_el_arbol_consulta_lotes_solo_cuando_el_filtro_jerarquico_esta_completo(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->assertSet('proyecto', null)
            ->assertSet('zona', null)
            ->assertSet('bloque', null)
            ->assertSet('nivel', null)
            ->assertSee('Completa el nivel para realizar la consulta de lotes.')
            ->set('proyecto', 'altavista')
            ->assertSet('zona', null)
            ->set('zona', 'norte')
            ->assertSet('bloque', null)
            ->set('bloque', 'A')
            ->assertSet('nivel', null)
            ->set('nivel', '1')
            ->assertSee('AS-N-A1-01')
            ->set('proyecto', 'bosques')
            ->assertSet('zona', null)
            ->assertSet('bloque', null)
            ->assertSet('nivel', null)
            ->assertSee('Completa el nivel para realizar la consulta de lotes.');
    }

    public function test_la_nueva_venta_permite_buscar_un_lote_desde_el_formulario(): void
    {
        $this->get(NuevaVenta::getUrl())
            ->assertOk()
            ->assertSee('Buscar lote disponible')
            ->assertSee('AS-N-A1-01')
            ->assertSee('Procesando la operación…');
    }

    public function test_el_registro_de_cliente_muestra_secciones_y_valida_los_datos_obligatorios(): void
    {
        Livewire::test(NuevaVenta::class)
            ->call('abrirModalCliente')
            ->assertSet('modalClienteAbierto', true)
            ->assertSee('1. Identificación')
            ->assertSee('2. Datos personales o empresariales')
            ->assertSee('3. Contacto y ubicación')
            ->assertSee('4. Perfil laboral')
            ->call('guardarNuevoCliente')
            ->assertHasErrors(['nuevoCliente.documento', 'nuevoCliente.nombres']);
    }
}
