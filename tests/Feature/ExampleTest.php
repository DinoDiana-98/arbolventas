<?php

namespace Tests\Feature;

use App\Filament\Pages\ArbolDeVentas;
use Livewire\Livewire;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_raiz_redirige_al_arbol_de_ventas(): void
    {
        $this->get('/')->assertRedirect(ArbolDeVentas::getUrl());
    }

    public function test_el_arbol_de_ventas_se_renderiza_en_el_entorno_de_demostracion(): void
    {
        $this->get(ArbolDeVentas::getUrl())
            ->assertOk()
            ->assertSee('VISTA DE PLANTA')
            ->assertSee('Selecciona un proyecto');
    }

    public function test_el_arbol_consulta_distribuciones_solo_con_los_filtros_completos(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->assertSee('Completa el nivel para realizar la consulta de distribuciones.')
            ->set('proyecto', 'altavista')
            ->set('zona', 'norte')
            ->set('bloque', 'A')
            ->set('nivel', '1')
            ->assertSee('AS-N-A1-01');
    }

    public function test_los_filtros_del_arbol_ordenan_sus_opciones_alfabeticamente(): void
    {
        Livewire::test(ArbolDeVentas::class)
            ->assertSet('zonasDisponibles', [])
            ->set('proyecto', 'altavista')
            ->assertSet('zonasDisponibles', ['norte', 'oriente', 'poniente', 'sur']);
    }
}
