<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StatusController;
use Illuminate\Support\Facades\Route;

// Every address here starts with /api/v1
Route::get('status', StatusController::class);

Route::get('categories', [CategoryController::class, 'index']);
Route::get('products', [ProductController::class, 'index']);
Route::get('products/{slug}', [ProductController::class, 'show']);

Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
    Route::post('register', 'register')->middleware('throttle:register');
    Route::post('login', 'login')->middleware('throttle:login');
    Route::post('refresh', 'refresh');
    Route::post('logout', 'logout');
});

Route::middleware('auth')->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
});
