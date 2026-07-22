<?php

namespace App\Providers;

use App\Modules\Clientes\Dominio\RepositorioDeClientes;
use App\Modules\Clientes\Infraestructura\Json\RepositorioDeClientesJson;
use App\Modules\Comercial\Dominio\RepositorioDeVendedores;
use App\Modules\Comercial\Infraestructura\Json\RepositorioDeVendedoresJson;
use App\Modules\Lotes\Dominio\RepositorioDeLotes;
use App\Modules\Lotes\Infraestructura\Json\RepositorioDeLotesJson;
use App\Modules\Ventas\Dominio\RepositorioDeVentas;
use App\Modules\Ventas\Infraestructura\Json\RepositorioDeVentasJson;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RepositorioDeClientes::class, RepositorioDeClientesJson::class);
        $this->app->bind(RepositorioDeVendedores::class, RepositorioDeVendedoresJson::class);
        $this->app->bind(RepositorioDeLotes::class, RepositorioDeLotesJson::class);
        $this->app->bind(RepositorioDeVentas::class, RepositorioDeVentasJson::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
