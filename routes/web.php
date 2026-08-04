<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BoletaController;
use App\Http\Controllers\BoletaMasivaController;

Route::get('/', [BoletaController::class, 'buscar']);

Route::get('/consulta', [BoletaController::class, 'consultaQr'])
    ->middleware('throttle:60,1');

Route::get('/masivo', [BoletaMasivaController::class, 'index']);
Route::get('/masivo/ccts', [BoletaMasivaController::class, 'ccts']);
Route::post('/masivo', [BoletaMasivaController::class, 'generar']);
Route::get('/buscar', function () {
    $query = request()->getQueryString();

    return redirect('/' . ($query ? '?' . $query : ''));
});
Route::post('/buscar', [BoletaController::class, 'resultado']);

Route::get('/boleta/{ciclo}/{idalumno}/{grado}', 
    [BoletaController::class, 'show']);

Route::get('/boleta/{ciclo}/{idalumno}/{grado}/pdf', 
    [BoletaController::class, 'pdf']);