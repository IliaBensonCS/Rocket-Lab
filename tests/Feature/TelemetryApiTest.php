<?php

namespace Tests\Feature;

use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemetryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_vue_frontend_page_loads(): void
    {
        $this->withoutVite();

        $response = $this->get('/telemetry-vue');

        $response->assertOk();
        $response->assertSee('<div id="app"></div>', false);
    }

    public function test_api_index_paginates_100_records_and_filters(): void
    {
        Telemetry::factory()->count(105)->create(['status' => 'nominal']);
        Telemetry::factory()->create([
            'satelliteId' => 'SAT-999',
            'status'      => 'critical',
        ]);

        $response = $this->getJson('/api/telemetry');
        $response->assertOk()
            ->assertJsonPath('per_page', 100)
            ->assertJsonCount(100, 'data');

        $filtered = $this->getJson('/api/telemetry?satelliteId=SAT-999&status=critical');
        $filtered->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.satelliteId', 'SAT-999');
    }

        public function test_api_store_creates_telemetry_with_segmented_datetime(): void
    {
        $payload = [
            'satelliteId' => 'SAT-003',
            'altitude'    => 420.5,
            'velocity'    => 7.8,
            'status'      => 'warning',
            'year'        => 2026,
            'month'       => 12,
            'day'         => 31,
            'hour'        => 8,
            'minute'      => 15,
            'second'      => 45,
        ];

        $response = $this->postJson('/api/telemetry', $payload);

        $response->assertCreated()
            ->assertJsonPath('satelliteId', 'SAT-003')
            ->assertJsonPath('status', 'warning')
            ->assertJsonPath('recorded_at', '2026-12-31T08:15:45.000000Z');
    }

    public function test_api_store_returns_422_on_invalid_fields(): void
    {
        $response = $this->postJson('/api/telemetry', [
            'satelliteId' => '',
            'altitude'    => -10,
            'velocity'    => 0,
            'status'      => 'unknown',
            'year'        => 2026,
            'month'       => 2,
            'day'         => 15,
            'hour'        => 25,
            'minute'      => 61,
            'second'      => -1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'satelliteId',
                'altitude',
                'velocity',
                'status',
                'hour',
                'minute',
                'second',
            ]);
    }

    public function test_api_store_returns_422_on_invalid_calendar_date(): void
    {
        $response = $this->postJson('/api/telemetry', [
            'satelliteId' => 'SAT-003',
            'altitude'    => 420.5,
            'velocity'    => 7.8,
            'status'      => 'nominal',
            'year'        => 2026,
            'month'       => 2,
            'day'         => 30,
            'hour'        => 12,
            'minute'      => 0,
            'second'      => 0,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['day']);
    }

    public function test_api_show_and_destroy_work(): void
    {
        $record = Telemetry::factory()->create(['satelliteId' => 'SAT-007']);

        $this->getJson("/api/telemetry/{$record->id}")
            ->assertOk()
            ->assertJsonPath('satelliteId', 'SAT-007');

        $this->deleteJson("/api/telemetry/{$record->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('telemetries', ['id' => $record->id]);
    }
}
