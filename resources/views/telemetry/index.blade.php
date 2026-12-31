<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Telemetry CRUD</title>
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: sans-serif;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
    </style>
</head>
<body>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <!-- Top Bar & Filters -->
    <div>
        <form method="GET" action="{{ route('telemetry.index') }}">
            <input type="text" name="satelliteId" value="{{ request('satelliteId') }}" placeholder="Filter Satellite ID...">

            <select name="status">
                <option value="">All Statuses</option>
                @foreach(['nominal', 'warning', 'critical'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>
                        {{ ucfirst($status) }}
                    </option>
                @endforeach
            </select>

            <button type="submit">Filter</button>
            <a href="{{ route('telemetry.index') }}">Reset</a>
        </form>

        <p><a href="{{ route('telemetry.create') }}">+ Add Record</a></p>
    </div>

    <!-- Data Table -->
    <table>
        <thead>
            <tr>
                @php
                    $columns = [
                        'satelliteId' => 'Satellite ID',
                        'altitude'    => 'Altitude',
                        'velocity'    => 'Velocity',
                        'status'      => 'Status',
                        'recorded_at' => 'Recorded At',
                    ];
                @endphp

                @foreach ($columns as $col => $label)
                    @php
                        $nextDir = ($sortBy === $col && $direction === 'asc') ? 'desc' : 'asc';
                    @endphp
                    <th>
                        <a href="{{ request()->fullUrlWithQuery(['sort' => $col, 'direction' => $nextDir]) }}">
                            {{ $label }}
                            @if ($sortBy === $col)
                                <span>{{ $direction === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </a>
                    </th>
                @endforeach
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->satelliteId }}</td>
                    <td>{{ number_format((float) $record->altitude, 2, '.', '') }}</td>
                    <td>{{ number_format((float) $record->velocity, 2, '.', '') }}</td>
                    <td>{{ $record->status }}</td>
                    <td>{{ $record->recorded_at->toIso8601ZuluString() }}</td>
                    <td>
                        <a href="{{ route('telemetry.show', $record) }}">View</a>
                        <a href="{{ route('telemetry.edit', $record) }}">Edit</a>
                        <form action="{{ route('telemetry.destroy', $record) }}" method="POST" style="display:inline;"
                            onsubmit="return confirm('Delete this record?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">Delete</button>
                        </form>
                    </td>

                </tr>
            @empty
                <tr>
                    <td colspan="6">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($records->hasPages())
        <p>
            @if ($records->onFirstPage())
                <span>&laquo; Previous</span>
            @else
                <a href="{{ $records->previousPageUrl() }}">&laquo; Previous</a>
            @endif

            | Page {{ $records->currentPage() }} of {{ $records->lastPage() }} |

            @if ($records->hasMorePages())
                <a href="{{ $records->nextPageUrl() }}">Next &raquo;</a>
            @else
                <span>Next &raquo;</span>
            @endif
        </p>
    @endif


</body>
</html>
