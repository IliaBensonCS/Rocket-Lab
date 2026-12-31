<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Telemetry extends Model
{
    /** @use HasFactory<\Database\Factories\TelemetryFactory> */
    use HasFactory;

    protected $fillable = [
        'satelliteId',
        'altitude',
        'velocity',
        'status',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'altitude' => 'float',
            'velocity' => 'float',
            'recorded_at' => 'datetime',
        ];
    }
}
