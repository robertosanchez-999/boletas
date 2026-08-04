<?php

use App\Http\Controllers\BoletaApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.key', 'throttle:boletas-api'])
    ->post('/boletas/pdf', [BoletaApiController::class, 'generarPdf']);
