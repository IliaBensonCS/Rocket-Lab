<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\TelemetryApiController;
use App\Models\Telemetry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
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
    
    private function makeJsonRequest(string $uri, string $method, array $data = []): Request
    {
        $request = Request::create($uri, $method, $data);
        $request->headers->set('Accept', 'application/json');

        return $request;
    }

    public function test_store_method_validates_and_returns_201_json_response(): void
    {
        $request = $this->makeJsonRequest('/api/telemetry', 'POST', [
            'satelliteId' => 'SAT-001',
            'altitude'    => 412.5,
            'velocity'    => 7.66,
            'status'      => 'nominal',
            'recorded_at' => '2026-12-31T08:09:15Z',
        ]);

        $response = $this->controller->store($request);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(201, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertSame('SAT-001', $data['satelliteId']);
        $this->assertEquals(412.5, $data['altitude']);
        $this->assertEquals(7.66, $data['velocity']);

        $record = Telemetry::first();
        $this->assertIsFloat($record->altitude);
        $this->assertIsFloat($record->velocity);
    }

    public function test_store_method_throws_validation_exception_for_non_iso8601_timestamp(): void
    {
        $request = Request::create('/api/telemetry', 'POST', [
            'satelliteId' => 'SAT-001',
            'altitude'    => 412.5,
            'velocity'    => 7.66,
            'status'      => 'nominal',
            'recorded_at' => '2026-12-31 08:09:15', // missing 'T' and 'Z'
        ]);

        try {
            $this->controller->store($request);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('recorded_at', $e->errors());
        }
    }

    public function test_store_method_throws_validation_exception_for_non_positive_numbers(): void
    {
        $request = Request::create('/api/telemetry', 'POST', [
            'satelliteId' => 'SAT-001',
            'altitude'    => 0,
            'velocity'    => -10.5,
            'status'      => 'critical',
            'recorded_at' => '2026-12-31T08:09:15Z',
        ]);

        try {
            $this->controller->store($request);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('altitude', $e->errors());
            $this->assertArrayHasKey('velocity', $e->errors());
        }
    }

    public function test_show_method_returns_single_record_json_response(): void
    {
        $telemetry = Telemetry::factory()->create([
            'satelliteId' => 'SAT-002',
        ]);

        $response = $this->controller->show($telemetry);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('SAT-002', $response->getData(true)['satelliteId']);
    }

    public function test_destroy_method_deletes_record_and_returns_empty_response(): void
    {
        $telemetry = Telemetry::factory()->create();

        $response = $this->controller->destroy($telemetry);

        $this->assertContains($response->getStatusCode(), [200, 204]);
        $this->assertDatabaseMissing('telemetries', ['id' => $telemetry->id]);
    }
}
