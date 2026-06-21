<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicController;
use Illuminate\Support\Facades\Route;

// ====== Endpoints públicos (consumidos por Angular sin auth) ======
Route::get('/areas',           [PublicController::class, 'areas']);
Route::get('/tramites',        [PublicController::class, 'tramites']);
Route::get('/tramites/{id}',   [PublicController::class, 'tramite']);
Route::get('/noticias',        [PublicController::class, 'noticias']);
Route::get('/noticias/{id}',   [PublicController::class, 'noticia']);
Route::get('/eventos',         [PublicController::class, 'eventos']);
Route::get('/eventos/{id}',    [PublicController::class, 'evento']);
Route::post('/eventos/{id}/registrar', [PublicController::class, 'registrarEnEvento']);

// ====== Autenticación (Sanctum tokens) ======
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login',    [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me',     [AuthController::class, 'me']);
        Route::post('/logout',[AuthController::class, 'logout']);
    });
});
