<?php

namespace App\Providers;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;
use App\Modules\Clientes\Infraestructura\Json\RepositorioDeClientesJson;
use App\Modules\Comercial\Dominio\RepositorioDeVendedores;
use App\Modules\Comercial\Infraestructura\Json\RepositorioDeVendedoresJson;
use App\Modules\Distribuciones\Dominio\RepositorioDeDistribuciones;
use App\Modules\Distribuciones\Infraestructura\Json\RepositorioDeDistribucionesJson;
use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use App\Modules\Ventas\Dominio\RepositorioDeParametrosFinancieros;
use App\Modules\Ventas\Infraestructura\Json\RepositorioDeParametrosFinancierosJson;
use App\Modules\Contratos\Dominio\RepositorioDeConfiguracionDeContrato;
use App\Modules\Contratos\Infraestructura\Json\RepositorioDeConfiguracionDeContratoJson;
use App\Modules\Ventas\Infraestructura\Json\RepositorioDeVentasJson;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Estos enlaces dicen qué implementación concreta debe usar Laravel para cada repositorio.
        $this->app->bind(RepositorioDeClientes::class, RepositorioDeClientesJson::class);
        $this->app->bind(RepositorioDeVendedores::class, RepositorioDeVendedoresJson::class);
        $this->app->bind(RepositorioDeDistribuciones::class, RepositorioDeDistribucionesJson::class);
        $this->app->bind(RepositorioDeVentas::class, RepositorioDeVentasJson::class);
        // Este enlace será el único punto a sustituir cuando los parámetros vengan de MySQL o de la API C#.
        $this->app->bind(RepositorioDeParametrosFinancieros::class, RepositorioDeParametrosFinancierosJson::class);
        // Igual que los parámetros financieros, hoy sale de JSON y mañana podrá salir de API sin alterar el contrato.
        $this->app->bind(RepositorioDeConfiguracionDeContrato::class, RepositorioDeConfiguracionDeContratoJson::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
