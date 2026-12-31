<?php

namespace Tests\Unit;

use App\Models\Telemetry;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TelemetryModelUnitTest extends TestCase
{
    public function test_fillable_attributes_are_properly_configured(): void
    {
        $telemetry = new Telemetry();

        $this->assertEquals([
            'satelliteId',
            'altitude',
            'velocity',
            'status',
            'recorded_at',
        ], $telemetry->getFillable());
    }

    public function test_altitude_and_velocity_cast_to_floats_in_memory(): void
    {
        $telemetry = new Telemetry([
            'satelliteId' => 'SAT-001',
            'altitude'    => '415',
            'velocity'    => '7.66',
            'status'      => 'nominal',
            'recorded_at' => '2026-12-31T08:09:00Z',
        ]);

        $this->assertIsFloat($telemetry->altitude);
        $this->assertIsFloat($telemetry->velocity);
        $this->assertSame(415.0, $telemetry->altitude);
        $this->assertSame(7.66, $telemetry->velocity);
    }

    public function test_iso8601_regex_pattern_matches_valid_and_rejects_invalid_strings(): void
    {
        $pattern = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/';

        $valid = [
            '2026-12-31T08:09:15Z',
            '2026-12-31T08:09:15.123Z',
            '2026-12-31T08:09:15+00:00',
            '2026-12-31T08:09:15-08:00',
        ];

        $invalid = [
            '2026-12-31',
            '2026-12-31 08:09:15',
            '2026-12-31T08:09:15', // missing Z or timezone offset
            'next friday',
        ];

        foreach ($valid as $timestamp) {
            $this->assertMatchesRegularExpression($pattern, $timestamp);
        }

        foreach ($invalid as $timestamp) {
            $this->assertDoesNotMatchRegularExpression($pattern, $timestamp);
        }
    }

    public function test_segmented_datetime_inputs_with_leading_zeros_assemble_into_carbon(): void
    {
        $input = [
            'year'   => '2026',
            'month'  => '08',
            'day'    => '09',
            'hour'   => '08',
            'minute' => '09',
            'second' => '05',
        ];

        $dt = Carbon::create(
            (int) $input['year'],
            (int) $input['month'],
            (int) $input['day'],
            (int) $input['hour'],
            (int) $input['minute'],
            (int) $input['second'],
            'UTC'
        );

        $this->assertSame('2026-08-09T08:09:05Z', $dt->toIso8601ZuluString());
    }
}
