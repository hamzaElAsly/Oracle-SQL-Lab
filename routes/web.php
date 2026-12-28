<?php

use App\Http\Controllers\LabController;
use App\Http\Controllers\DbaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LabController::class, 'dashboard'])->name('dashboard');
Route::get('/commandes/standard', [LabController::class, 'standard'])->name('standard');
Route::get('/commandes/optimise', [LabController::class, 'optimise'])->name('optimise');
Route::get('/diagnostic', [LabController::class, 'diagnostic'])->name('diagnostic');
Route::get('/benchmark', [LabController::class, 'benchmark'])->name('benchmark');
Route::get('/monitoring', [DbaController::class, 'monitoring'])->name('monitoring');
Route::get('/reports', [DbaController::class, 'reports'])->name('reports');
Route::get('/reports/export.csv', [DbaController::class, 'export'])->name('reports.export');
