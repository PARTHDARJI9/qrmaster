<?php

use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

// Health check endpoint
Route::get('/health', HealthCheckController::class)->name('health');

// Root route
Route::get('/', function () {
    return view('welcome');
});
