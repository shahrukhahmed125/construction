<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Operational Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #6b7280; font-size: 9px; margin-bottom: 16px; }
        h2 { font-size: 12px; margin: 18px 0 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 7px; text-align: left; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; letter-spacing: 0.04em; }
        .num { text-align: right; }
        .empty { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
    <h1>{{ \App\Models\Setting::get('general.company_name', 'Construction') }} — Operational Report</h1>
    <div class="meta">Generated {{ $generatedAt->format('d M Y, h:i A') }}</div>

    <h2>Delayed Phases ({{ $delayedPhases->count() }})</h2>
    @if($delayedPhases->isEmpty())
        <p class="empty">No delayed phases.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Site</th>
                    <th>Phase</th>
                    <th>Approved End</th>
                    <th>Forecast End</th>
                    <th>Actual End</th>
                    <th class="num">Progress %</th>
                </tr>
            </thead>
            <tbody>
                @foreach($delayedPhases as $phase)
                    <tr>
                        <td>{{ $phase->site?->name ?? '—' }}</td>
                        <td>{{ $phase->phase_name }}</td>
                        <td>{{ $phase->approved_end_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $phase->forecast_end_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $phase->actual_end_date?->format('d M Y') ?? '—' }}</td>
                        <td class="num">{{ $phase->progress }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
