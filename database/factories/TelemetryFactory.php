<?php

namespace Database\Factories;

use App\Models\Telemetry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Telemetry>
 */
class TelemetryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'satelliteId' => fake()->bothify('SAT-####'),
            'altitude'    => fake()->randomFloat(2, 400, 2000), // nominal km (LEO range)
            'velocity'    => fake()->randomFloat(2, 7.0, 8.0), // nominal km/s
            'status'      => 'nominal',
            'recorded_at' => now(),
        ];
    }

    /**
     * State for a warning-level anomaly (minor orbital dip / drag).
     */
    public function warning(): static
    {
        return $this->state(fn (array $attributes) => [
            'altitude' => fake()->randomFloat(2, 300.0, 399.999),
            'velocity' => fake()->randomFloat(3, 8.001, 8.999),
            'status'   => 'warning',
        ]);
    }

    /**
     * State for a critical-level anomaly (severe orbital decay).
     */
    public function critical(): static
    {
        return $this->state(fn (array $attributes) => [
            'altitude' => fake()->randomFloat(2, 200.0, 299.999),
            'velocity' => fake()->randomFloat(3, 9.000, 9.999),
            'status'   => 'critical',
        ]);
    }
}
