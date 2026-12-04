<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\Jurado;
use App\Http\Controllers\ResultadosController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

// Link público de resultados (sólo funciona cuando el admin los publica).
Route::get('/resultados/{token}', [ResultadosController::class, 'publico'])->name('resultados.publico');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route(
        auth()->user()->esAdmin() ? 'admin.dashboard' : 'jurado.index'
    ))->name('home');

    Route::get('/cuenta', [CuentaController::class, 'edit'])->name('cuenta.edit');
    Route::put('/cuenta', [CuentaController::class, 'update'])->name('cuenta.update');

    // ---------------- Administración ----------------
    Route::prefix('admin')->name('admin.')->middleware('rol:admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('convocatorias', Admin\ConvocatoriaController::class)
            ->except('show')->parameters(['convocatorias' => 'convocatoria']);
        Route::post('convocatorias/{convocatoria}/estado', [Admin\ConvocatoriaController::class, 'estado'])
            ->name('convocatorias.estado');

        Route::resource('criterios', Admin\CriterioController::class)->except('show');
        Route::resource('proyectos', Admin\ProyectoController::class);
        Route::resource('jurados', Admin\JuradoController::class)->except('show')
            ->parameters(['jurados' => 'jurado']);

        Route::get('ranking', [Admin\RankingController::class, 'index'])->name('ranking');
        Route::get('resultados', [ResultadosController::class, 'admin'])->name('resultados');
        Route::post('resultados/publicar', [ResultadosController::class, 'publicar'])->name('resultados.publicar');
        Route::get('ranking/exportar', [Admin\RankingController::class, 'exportar'])->name('ranking.exportar');
        Route::post('proyectos/{proyecto}/seleccion', [Admin\RankingController::class, 'seleccion'])
            ->name('proyectos.seleccion');
    });

    // ---------------- Jurado ----------------
    Route::prefix('jurado')->name('jurado.')->middleware('rol:jurado')->group(function () {
        Route::get('/', [Jurado\VotacionController::class, 'index'])->name('index');
        Route::get('resultados', [ResultadosController::class, 'jurado'])->name('resultados');
        Route::get('proyectos/{proyecto}', [Jurado\VotacionController::class, 'show'])->name('proyecto');
        Route::post('proyectos/{proyecto}', [Jurado\VotacionController::class, 'store'])->name('votar');
    });
});
