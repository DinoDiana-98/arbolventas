<?php

use App\Http\Controllers\ImprimirContratoController;
use Illuminate\Support\Facades\Route;

Route::get('/contratos/{venta}/imprimir', ImprimirContratoController::class)
    ->middleware(app()->environment(['local', 'testing']) ? [] : ['auth'])
    ->name('contratos.imprimir');
