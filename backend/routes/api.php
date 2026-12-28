<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\StatusController;
use Illuminate\Support\Facades\Route;

// Every address here starts with /api/v1
Route::get('status', StatusController::class);

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('register', 'register')->middleware('throttle:register');
    Route::post('login', 'login')->middleware('throttle:login');
    Route::post('refresh', 'refresh');
    Route::post('logout', 'logout');
});

Route::middleware('auth')->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
});
