<?php

use App\Http\Controllers\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/telemetry');

Route::resource('telemetry', TelemetryController::class);

Route::view('/telemetry-vue', 'telemetry-vue');
