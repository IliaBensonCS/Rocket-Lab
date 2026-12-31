<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Telemetry Record</title>
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: sans-serif;
            margin: 2rem;
        }
        .container {
            max-width: 500px;
        }
        .field {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 0.25rem;
        }
        input, select {
            width: 100%;
            padding: 6px;
            border: 1px solid #000;
            box-sizing: border-box;
        }
        .datetime-boxes {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .datetime-boxes input {
            width: 3.2rem;
            text-align: center;
            padding: 6px 2px;
        }
        .datetime-boxes input.year {
            width: 4.5rem;
        }
        .datetime-boxes span {
            font-weight: bold;
            font-family: monospace;
        }
        .actions {
            margin-top: 1.5rem;
        }
        button {
            padding: 6px 14px;
            border: 1px solid #000;
            background: #000;
            color: #fff;
            cursor: pointer;
        }
        a {
            margin-right: 1rem;
            color: #000;
        }
        .errors {
            border: 1px solid #000;
            padding: 0.75rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Edit Telemetry Record #{{ $telemetry->id }}</h1>

    @if ($errors->any())
        <div class="errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $dt = \Illuminate\Support\Carbon::parse($telemetry->recorded_at);
    @endphp

    <form method="POST" action="{{ route('telemetry.update', $telemetry) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="satelliteId">Satellite ID</label>
            <input type="text" id="satelliteId" name="satelliteId"
                   value="{{ old('satelliteId', $telemetry->satelliteId) }}" required>
        </div>

        <div class="field">
            <label for="altitude">Altitude</label>
            <input type="number" step="any" id="altitude" name="altitude"
                   value="{{ old('altitude', $telemetry->altitude) }}" required>
        </div>

        <div class="field">
            <label for="velocity">Velocity</label>
            <input type="number" step="any" id="velocity" name="velocity"
                   value="{{ old('velocity', $telemetry->velocity) }}" required>
        </div>

        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status" required>
                @foreach(['nominal', 'warning', 'critical'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $telemetry->status) === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="year">Recorded At (YYYY-MM-DDTHH:MM:SS)</label>
            <div class="datetime-boxes">
                <input type="number" id="year" name="year" class="year" placeholder="YYYY"
                       min="1970" max="2099" required
                       value="{{ old('year', $dt->format('Y')) }}">
                <span>-</span>
                <input type="number" name="month" placeholder="MM"
                       min="1" max="12" required
                       value="{{ old('month', $dt->format('m')) }}">
                <span>-</span>
                <input type="number" name="day" placeholder="DD"
                       min="1" max="31" required
                       value="{{ old('day', $dt->format('d')) }}">
                <span>T</span>
                <input type="number" name="hour" placeholder="HH"
                       min="0" max="23" required
                       value="{{ old('hour', $dt->format('H')) }}">
                <span>:</span>
                <input type="number" name="minute" placeholder="MM"
                       min="0" max="59" required
                       value="{{ old('minute', $dt->format('i')) }}">
                <span>:</span>
                <input type="number" name="second" placeholder="SS"
                       min="0" max="59" required
                       value="{{ old('second', $dt->format('s')) }}">
            </div>
        </div>

        <div class="actions">
            <a href="{{ route('telemetry.index') }}">Cancel</a>
            <button type="submit">Update Record</button>
        </div>
    </form>
</div>
</body>
</html>
