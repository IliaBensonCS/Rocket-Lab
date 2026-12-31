<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Telemetry Record #{{ $telemetry->id }}</title>
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: sans-serif;
        }
        table {
            width: 100%;
            max-width: 600px;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        th {
            width: 35%;
        }
    </style>
</head>
<body>

    <h1>Telemetry Record #{{ $telemetry->id }}</h1>

    <p>
        <a href="{{ route('telemetry.index') }}">&laquo; Back to List</a> |
        <a href="{{ route('telemetry.edit', $telemetry) }}">Edit</a> |
        <form action="{{ route('telemetry.destroy', $telemetry) }}" method="POST" style="display:inline;"
              onsubmit="return confirm('Delete this record?')">
            @csrf
            @method('DELETE')
            <button type="submit">Delete</button>
        </form>
    </p>

    <table>
        <tbody>
            <tr>
                <th>ID</th>
                <td>{{ $telemetry->id }}</td>
            </tr>
            <tr>
                <th>Satellite ID</th>
                <td>{{ $telemetry->satelliteId }}</td>
            </tr>
            <tr>
                <th>Altitude</th>
                <td>{{ number_format((float) $telemetry->altitude, 2, '.', '') }}</td>
            </tr>
            <tr>
                <th>Velocity</th>
                <td>{{ number_format((float) $telemetry->velocity, 2, '.', '') }}</td>
            </tr>
            <tr>
                <th>Status</th>
                <td>{{ $telemetry->status }}</td>
            </tr>
            <tr>
                <th>Recorded At</th>
                <td>{{ $telemetry->recorded_at?->toIso8601ZuluString() }}</td>
            </tr>
        </tbody>
    </table>

</body>
</html>
