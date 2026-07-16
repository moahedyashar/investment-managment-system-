<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { color: #162133; font-size: 11px; margin: 0; }
        .head { border-bottom: 2px solid #2b3d57; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 16px; font-weight: bold; color: #2b3d57; }
        .muted { color: #6d85a8; font-size: 10px; }
        h1 { font-size: 14px; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
        th { background: #f1f5f9; font-size: 9px; text-transform: uppercase; color: #4a6388; }
        .totals { margin-top: 14px; width: 50%; }
        .totals td { border: none; padding: 3px 6px; }
        .totals .label { color: #6d85a8; }
        .totals .value { text-align: right; font-weight: bold; }
        .filters { margin-top: 6px; }
        .sign { margin-top: 48px; width: 100%; }
        .sign td { border: none; padding-top: 30px; }
        .sigline { border-top: 1px solid #2b3d57; width: 70%; padding-top: 4px; color: #6d85a8; font-size: 10px; }
        .empty { color: #6d85a8; font-style: italic; padding: 16px 0; }
    </style>
</head>
<body>
    <div class="head">
        <div class="brand">{{ config('app.name') }}</div>
        <div class="muted">Generated {{ now()->format('M j, Y H:i') }}</div>
    </div>

    <h1>{{ $report->title }}</h1>
    @if ($report->subtitle)
        <div class="muted">{{ $report->subtitle }}</div>
    @endif
    @if ($report->period)
        <div class="muted">Period: {{ $report->period }}</div>
    @endif

    @if (! empty($report->filters))
        <div class="filters muted">
            @foreach ($report->filters as $label => $value)
                <strong>{{ $label }}:</strong> {{ $value }}@if (! $loop->last) · @endif
            @endforeach
        </div>
    @endif

    @if ($report->isEmpty())
        <p class="empty">No records for the selected criteria.</p>
    @else
        <table>
            <thead>
                <tr>@foreach ($report->columns as $col)<th>{{ $col }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach ($report->rows as $row)
                    <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! empty($report->totals))
        <table class="totals">
            @foreach ($report->totals as $label => $value)
                <tr><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td></tr>
            @endforeach
        </table>
    @endif

    <table class="sign">
        <tr>
            <td><div class="sigline">Prepared by</div></td>
            <td><div class="sigline">Approved by</div></td>
        </tr>
    </table>
</body>
</html>
