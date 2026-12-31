<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

use App\Http\Requests\StoreTelemetryRequest;
use App\Http\Requests\UpdateTelemetryRequest;
use App\Models\Telemetry;

class TelemetryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $allowedSorts = ['satelliteId', 'altitude', 'velocity', 'status', 'recorded_at'];
        $sortBy = in_array($request->query('sort'), $allowedSorts) ? $request->query('sort') : 'recorded_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';

        $records = Telemetry::query()
            ->when($request->filled('satelliteId'), fn($q) => $q->where('satelliteId', 'like', '%' . $request->satelliteId . '%'))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->orderBy($sortBy, $direction)
            ->paginate(100)
            ->withQueryString(); // Keeps filters & sort active across pages

        return view('telemetry.index', compact('records', 'sortBy', 'direction'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('telemetry.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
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

        Telemetry::create([
            'satelliteId' => $validated['satelliteId'],
            'altitude'    => $validated['altitude'],
            'velocity'    => $validated['velocity'],
            'status'      => $validated['status'],
            'recorded_at' => $recordedAt,
        ]);

        return redirect()->route('telemetry.index')->with('success', 'Record created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Telemetry $telemetry): View
    {
        return view('telemetry.show', compact('telemetry'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Telemetry $telemetry): View
    {
        return view('telemetry.edit', compact('telemetry'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Telemetry $telemetry): RedirectResponse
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
            (int) $validated['second']
        );

        $telemetry->update([
            'satelliteId' => $validated['satelliteId'],
            'altitude'    => $validated['altitude'],
            'velocity'    => $validated['velocity'],
            'status'      => $validated['status'],
            'recorded_at' => $recordedAt,
        ]);

        return redirect()->route('telemetry.index')->with('success', 'Record updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Telemetry $telemetry): RedirectResponse
    {
        $telemetry->delete();

        return redirect()->route('telemetry.index')->with('success', 'Record deleted.');
    }
}
