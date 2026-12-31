<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Telemetry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TelemetryApiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $allowedSorts = ['satelliteId', 'altitude', 'velocity', 'status', 'recorded_at'];
        $sortBy = in_array($request->query('sort'), $allowedSorts) ? $request->query('sort') : 'recorded_at';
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
            'recorded_at' => [
                'required',
                'string',
                // Enforces YYYY-MM-DDTHH:MM:SS (with optional milliseconds and Z or +/-HH:MM offset)
                'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2})$/',
                'date', // Ensures the calendar date/time is actually valid (e.g., rejects Feb 30)
            ],
        ]);

        // Explicitly cast to float
        $validated['altitude'] = (float) $validated['altitude'];
        $validated['velocity'] = (float) $validated['velocity'];

        // Optional: Normalize recorded_at to UTC ISO-8601 Zulu format for consistent DB storage
        // Remove this line if your DB column expects a standard SQL datetime string ('Y-m-d H:i:s')
        $validated['recorded_at'] = Carbon::parse($validated['recorded_at'])->toIso8601ZuluString();

        $telemetry = Telemetry::create($validated);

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
