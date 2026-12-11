<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CursoController;
use App\Http\Controllers\Api\ExperienciaController;
use App\Http\Controllers\Api\FormacionController;
use App\Http\Controllers\Api\HabilidadController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\ProyectoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — todas las rutas tienen el prefijo /api
|--------------------------------------------------------------------------
*/

// ---------- Rutas públicas (sin autenticación) ----------
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/perfiles', [PerfilController::class, 'index']);
Route::get('/perfiles/{perfil}', [PerfilController::class, 'show']);

$recursos = [
    'cursos' => CursoController::class,
    'habilidades' => HabilidadController::class,
    'experiencias' => ExperienciaController::class,
    'proyectos' => ProyectoController::class,
    'formaciones' => FormacionController::class,
];

foreach ($recursos as $uri => $controlador) {
    Route::get("/$uri", [$controlador, 'index']);
    Route::get("/$uri/{id}", [$controlador, 'show'])->whereNumber('id');
}

// ---------- Rutas protegidas con middleware JWT ----------
Route::middleware('auth:api')->group(function () use ($recursos) {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::put('/perfiles/{perfil}', [PerfilController::class, 'update']);
    Route::post('/perfiles/{perfil}/foto', [PerfilController::class, 'subirFoto']);

    foreach ($recursos as $uri => $controlador) {
        Route::post("/$uri", [$controlador, 'store']);
        Route::put("/$uri/{id}", [$controlador, 'update'])->whereNumber('id');
        Route::delete("/$uri/{id}", [$controlador, 'destroy'])->whereNumber('id');
    }
});
