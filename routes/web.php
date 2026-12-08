<?php

use App\Http\Controllers\IntegralController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IntegralController::class, 'index'])->name('integral');
