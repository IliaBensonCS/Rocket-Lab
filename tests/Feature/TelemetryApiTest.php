<?php

namespace Tests\Feature;

use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemetryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_index_returns_telemetry_records_as_json(): void
    {
        Telemetry::factory()->count(3)->create();

        $response = $this->getJson(route('api.telemetry.index'));

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_api_store_validates_iso8601_and_stores_positive_floats(): void
    {
        $payload = [
            'satelliteId' => 'SAT-001',
            'altitude'    => 412,       // integer input should be stored/returned as float
            'velocity'    => 7.66,
            'status'      => 'nominal',
            'recorded_at' => '2026-12-31T08:09:15Z',
        ];

        $response = $this->postJson(route('api.telemetry.store'), $payload);

        $response->assertStatus(201)
            ->assertJsonPath('satelliteId', 'SAT-001')
            ->assertJsonPath('status', 'nominal');

        $this->assertDatabaseHas('telemetries', [
            'satelliteId' => 'SAT-001',
            'status'      => 'nominal',
        ]);

        $record = Telemetry::first();
        $this->assertIsFloat($record->altitude);
        $this->assertIsFloat($record->velocity);
    }

    public function test_api_store_rejects_non_iso8601_timestamps(): void
    {
        $invalidTimestamps = [
            '2026-12-31',                // missing time and Z/offset
            '2026-12-31 08:09:15',       // space instead of T, missing Z/offset
            'next friday',               // loose natural language date
            '2026-02-30T08:09:15Z',      // invalid calendar day
        ];

        foreach ($invalidTimestamps as $badTimestamp) {
            $response = $this->postJson(route('api.telemetry.store'), [
                'satelliteId' => 'SAT-001',
                'altitude'    => 400.5,
                'velocity'    => 7.5,
                'status'      => 'nominal',
                'recorded_at' => $badTimestamp,
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['recorded_at']);
        }
    }

    public function test_api_store_rejects_zero_or_negative_altitude_and_velocity(): void
    {
        $response = $this->postJson(route('api.telemetry.store'), [
            'satelliteId' => 'SAT-001',
            'altitude'    => 0,
            'velocity'    => -5.2,
            'status'      => 'warning',
            'recorded_at' => '2026-12-31T08:09:15Z',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['altitude', 'velocity']);
    }

    public function test_api_show_and_destroy_work_as_expected(): void
    {
        $telemetry = Telemetry::factory()->create();

        $this->getJson(route('api.telemetry.show', $telemetry))
            ->assertStatus(200)
            ->assertJsonPath('id', $telemetry->id);

        $this->deleteJson(route('api.telemetry.destroy', $telemetry))
            ->assertNoContent();

        $this->assertDatabaseMissing('telemetries', ['id' => $telemetry->id]);
    }
}
