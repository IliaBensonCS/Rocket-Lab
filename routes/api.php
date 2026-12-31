<?php

use App\Http\Controllers\Api\TelemetryApiController;
use Illuminate\Support\Facades\Route;

Route::apiResource('telemetry', TelemetryApiController::class)
    ->only(['index', 'store', 'show', 'destroy'])
    ->names('api.telemetry');