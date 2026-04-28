<?php

use App\Http\Controllers\RouteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/vue-embedded', 'vue-embedded');

Route::post('/routes/calculate', [RouteController::class, 'generate']);

Route::prefix('routes')->group(function () {
    Route::get('/', [RouteController::class, 'index']);
    Route::post('/', [RouteController::class, 'store']);
});
