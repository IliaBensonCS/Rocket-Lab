<?php

use App\Http\Controllers\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/telemetry');

Route::resource('telemetry', TelemetryController::class);

// Route::get('/telemetry', function () {
//     return view('home');
// });

// Route::post('/telemetry', function () {
//     return view('home');
// });

// Route::get('/telemetry/{id}', function ($id) {
//     return view('home');
// });

// Route::delete('/telemetry/{id}', function ($id) {
//     return view('home');
// });