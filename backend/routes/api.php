<?php

use App\Http\Controllers\Api\StatusController;
use Illuminate\Support\Facades\Route;

// Every address here starts with /api/v1
Route::get('status', StatusController::class);
