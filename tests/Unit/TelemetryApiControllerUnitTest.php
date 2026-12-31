<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\TelemetryApiController;
use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TelemetryApiControllerUnitTest extends TestCase
{
    use RefreshDatabase;

    private TelemetryApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new TelemetryApiController();
    }

    private function makeJsonRequest(string $uri, string $method = 'GET', array $data = []): Request
    {
        $request = Request::create($uri, $method, $data);
        $request->headers->set('Accept', 'application/json');

        return $request;
    }

    public function test_index_returns_paginated_filtered_and_sorted_records(): void
    {
        Telemetry::factory()->create([
            'satelliteId' => 'SAT-001',
            'status'      => 'nominal',
            'altitude'    => 500.25,
        ]);
        Telemetry::factory()->create([
            'satelliteId' => 'SAT-002',
            'status'      => 'critical',
            'altitude'    => 400.10,
        ]);

        $request = $this->makeJsonRequest('/api/telemetry', 'GET', [
            'satelliteId' => 'SAT-002',
            'status'      => 'critical',
            'sort'        => 'altitude',
            'direction'   => 'asc',
        ]);

        $response = $this->controller->index($request);
        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(100, $payload['per_page']);
        $this->assertCount(1, $payload['data']);
        $this->assertSame('SAT-002', $payload['data'][0]['satelliteId']);
    }

    public function test_store_creates_record_with_segmented_utc_fields(): void
    {
        $request = $this->makeJsonRequest('/api/telemetry', 'POST', [
            'satelliteId' => 'SAT-001',
            'altitude'    => 550.75,
            'velocity'    => 7.66,
            'status'      => 'nominal',
            'year'        => 2026,
            'month'       => 12,
            'day'         => 31,
            'hour'        => 14,
            'minute'      => 30,
            'second'      => 0,
        ]);

        $response = $this->controller->store($request);
        $payload = $response->getData(true);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('SAT-001', $payload['satelliteId']);
        $this->assertEquals(550.75, $payload['altitude']);
        $this->assertEquals(7.66, $payload['velocity']);
        $this->assertSame('nominal', $payload['status']);
        $this->assertSame('2026-12-31T14:30:00.000000Z', $payload['recorded_at']);

        $this->assertDatabaseHas((new Telemetry())->getTable(), [
            'satelliteId' => 'SAT-001',
            'status'      => 'nominal',
        ]);
    }

    public function test_store_rejects_invalid_calendar_date(): void
    {
        $this->expectException(ValidationException::class);

        $request = $this->makeJsonRequest('/api/telemetry', 'POST', [
            'satelliteId' => 'SAT-001',
            'altitude'    => 550.75,
            'velocity'    => 7.66,
            'status'      => 'nominal',
            'year'        => 2026,
            'month'       => 2,
            'day'         => 30,
            'hour'        => 12,
            'minute'      => 0,
            'second'      => 0,
        ]);

        $this->controller->store($request);
    }

    public function test_show_returns_single_record(): void
    {
        $telemetry = Telemetry::factory()->create(['satelliteId' => 'SAT-009']);

        $response = $this->controller->show($telemetry);
        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('SAT-009', $payload['satelliteId']);
    }

    public function test_destroy_deletes_record(): void
    {
        $telemetry = Telemetry::factory()->create();

        $response = $this->controller->destroy($telemetry);

        $this->assertSame(204, $response->getStatusCode());
        $this->assertDatabaseMissing((new Telemetry())->getTable(), ['id' => $telemetry->id]);

    }
}
