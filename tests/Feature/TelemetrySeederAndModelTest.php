<?php

namespace Tests\Feature;

use App\Models\Telemetry;
use Database\Seeders\TelemetrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TelemetrySeederAndModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_factory_creates_valid_record_with_float_casts(): void
    {
        $telemetry = Telemetry::factory()->create([
            'altitude' => '408.75',
            'velocity' => '7.66',
        ]);

        $fresh = $telemetry->fresh();

        $this->assertIsFloat($fresh->altitude);
        $this->assertIsFloat($fresh->velocity);
        $this->assertSame(408.75, $fresh->altitude);
        $this->assertSame(7.66, $fresh->velocity);
        $this->assertContains($fresh->status, ['nominal', 'warning', 'critical']);
        $this->assertInstanceOf(Carbon::class, Carbon::parse($fresh->recorded_at));
    }

    public function test_telemetry_seeder_generates_records_for_satellites_with_valid_statuses(): void
    {
        $this->seed(TelemetrySeeder::class);

        $this->assertGreaterThan(0, Telemetry::count());

        $statuses = Telemetry::distinct()->pluck('status')->toArray();
        $this->assertNotEmpty($statuses);

        foreach ($statuses as $status) {
            $this->assertContains($status, ['nominal', 'warning', 'critical']);
        }
    }
}
