<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Telemetry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class TelemetryApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $allowedSorts = ['satelliteId', 'altitude', 'velocity', 'status', 'recorded_at'];
        $sortBy = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : 'recorded_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $records = Telemetry::query()
            ->when($request->filled('satelliteId'), fn ($q) => $q->where('satelliteId', 'like', $request->satelliteId . '%'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy($sortBy, $direction)
            ->paginate(100)
            ->withQueryString();

        return response()->json($records);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'satelliteId' => ['required', 'string', 'max:255'],
            'altitude'    => ['required', 'numeric', 'gt:0'],
            'velocity'    => ['required', 'numeric', 'gt:0'],
            'status'      => ['required', 'in:nominal,warning,critical'],
            'year'        => ['required', 'numeric', 'digits:4', 'between:1970,2099'],
            'month'       => ['required', 'numeric', 'between:1,12'],
            'day'         => ['required', 'numeric', 'between:1,31'],
            'hour'        => ['required', 'numeric', 'between:0,23'],
            'minute'      => ['required', 'numeric', 'between:0,59'],
            'second'      => ['required', 'numeric', 'between:0,59'],
        ]);

        if (!checkdate((int) $validated['month'], (int) $validated['day'], (int) $validated['year'])) {
            throw ValidationException::withMessages([
                'day' => 'The selected calendar date is invalid (e.g., February 30).',
            ]);
        }

        $recordedAt = Carbon::create(
            (int) $validated['year'],
            (int) $validated['month'],
            (int) $validated['day'],
            (int) $validated['hour'],
            (int) $validated['minute'],
            (int) $validated['second'],
            'UTC'
        );

        $telemetry = Telemetry::create([
            'satelliteId' => $validated['satelliteId'],
            'altitude'    => (float) $validated['altitude'],
            'velocity'    => (float) $validated['velocity'],
            'status'      => $validated['status'],
            'recorded_at' => $recordedAt,
        ]);

        return response()->json($telemetry, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Telemetry $telemetry): JsonResponse
    {
        return response()->json($telemetry);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Telemetry $telemetry): JsonResponse
    {
        $telemetry->delete();

        return response()->json(null, 204);
    }
}
