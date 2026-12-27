<?php

use App\Http\Controllers\LabController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LabController::class, 'dashboard'])->name('dashboard');
Route::get('/commandes/standard', [LabController::class, 'standard'])->name('standard');
Route::get('/commandes/optimise', [LabController::class, 'optimise'])->name('optimise');
Route::get('/diagnostic', [LabController::class, 'diagnostic'])->name('diagnostic');
Route::get('/benchmark', [LabController::class, 'benchmark'])->name('benchmark');
