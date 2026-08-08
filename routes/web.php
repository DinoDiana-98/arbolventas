<?php

use App\Http\Controllers\ImprimirContratoController;
use App\Http\Controllers\ImprimirComprobanteDeDistribucionController;
use Illuminate\Support\Facades\Route;

Route::get('/contratos/{venta}/imprimir', ImprimirContratoController::class)
    ->middleware(app()->environment(['local', 'testing']) ? [] : ['auth'])
    ->name('contratos.imprimir');

// El comprobante está disponible aun si no hay venta; el contrato queda reservado para Vendido y Entregado.
Route::get('/distribuciones/{distribucion}/comprobante', ImprimirComprobanteDeDistribucionController::class)
    ->middleware(app()->environment(['local', 'testing']) ? [] : ['auth'])
    ->name('comprobantes.distribucion.imprimir');
