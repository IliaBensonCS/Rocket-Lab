<?php

namespace Tests\Feature;

use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TelemetryWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_displays_iso8601_zulu_timestamps_and_simple_pagination(): void
    {
        Telemetry::factory()->count(105)->create([
            'recorded_at' => '2026-12-31 08:09:00',
        ]);

        $response = $this->get(route('telemetry.index'));

        $response->assertStatus(200)
            ->assertSee('2026-12-31T08:09:00Z')
            ->assertSee('Next');
    }

    public function test_index_filters_by_satellite_id_prefix(): void
    {
        Telemetry::factory()->create(['satelliteId' => 'SAT-001']);
        Telemetry::factory()->create(['satelliteId' => 'SAT-002']);
        Telemetry::factory()->create(['satelliteId' => 'ISS-999']);

        $response = $this->get(route('telemetry.index', ['satelliteId' => 'SAT-']));

        $response->assertStatus(200)
            ->assertSee('SAT-001')
            ->assertSee('SAT-002')
            ->assertDontSee('ISS-999');
    }

    public function test_show_view_renders_single_telemetry_record(): void
    {
        $telemetry = Telemetry::factory()->create([
            'satelliteId' => 'SAT-007',
            'recorded_at' => '2026-12-31 14:30:00',
        ]);

        $response = $this->get(route('telemetry.show', $telemetry));

        $response->assertStatus(200)
            ->assertSee('SAT-007')
            ->assertSee('2026-12-31T14:30:00Z');
    }

    public function test_store_accepts_segmented_datetime_inputs_with_leading_zeros(): void
    {
        $response = $this->post(route('telemetry.store'), [
            'satelliteId' => 'SAT-001',
            'altitude'    => '420.5',
            'velocity'    => '7.8',
            'status'      => 'nominal',
            'year'        => '2026',
            'month'       => '08',
            'day'         => '09',
            'hour'        => '08',
            'minute'      => '09',
            'second'      => '05',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('telemetry.index'));

        $record = Telemetry::first();
        $this->assertNotNull($record);
        $this->assertEquals('2026-08-09 08:09:05', Carbon::parse($record->recorded_at)->format('Y-m-d H:i:s'));
    }

    public function test_update_accepts_segmented_datetime_inputs_with_leading_zeros(): void
    {
        $telemetry = Telemetry::factory()->create([
            'satelliteId' => 'SAT-001',
            'recorded_at' => '2026-01-01 00:00:00',
        ]);

        $response = $this->put(route('telemetry.update', $telemetry), [
            'satelliteId' => 'SAT-001',
            'altitude'    => '500.25',
            'velocity'    => '7.55',
            'status'      => 'critical',
            'year'        => '2026',
            'month'       => '09',
            'day'         => '08',
            'hour'        => '09',
            'minute'      => '08',
            'second'      => '00',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('telemetry.index'));

        $fresh = $telemetry->fresh();
        $this->assertSame('critical', $fresh->status);
        $this->assertSame(500.25, $fresh->altitude);
        $this->assertEquals('2026-09-08 09:08:00', Carbon::parse($fresh->recorded_at)->format('Y-m-d H:i:s'));
    }

    public function test_destroy_deletes_record_and_redirects(): void
    {
        $telemetry = Telemetry::factory()->create();

        $response = $this->delete(route('telemetry.destroy', $telemetry));

        $response->assertRedirect(route('telemetry.index'));
        $this->assertDatabaseMissing('telemetries', ['id' => $telemetry->id]);
    }
}
