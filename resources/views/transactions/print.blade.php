<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $transaction->reference }} · {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; color: #162133; margin: 0; padding: 40px; }
        .doc { max-width: 720px; margin: 0 auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #2b3d57; padding-bottom: 16px; }
        .brand { font-size: 18px; font-weight: 700; color: #2b3d57; }
        h1 { font-size: 16px; margin: 24px 0 4px; }
        .ref { color: #6d85a8; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        th { background: #f1f5f9; text-transform: uppercase; font-size: 11px; letter-spacing: .04em; color: #4a6388; }
        .right { text-align: right; }
        .meta { margin-top: 20px; font-size: 13px; }
        .meta dt { color: #6d85a8; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; }
        .row { display: flex; justify-content: space-between; padding: 3px 0; }
        @media print { body { padding: 0; } .noprint { display: none; } }
    </style>
</head>
<body>
    <div class="doc">
        <div class="head">
            <div class="brand">{{ config('app.name') }}</div>
            <div class="ref">Generated {{ now()->format('M j, Y H:i') }}</div>
        </div>

        <h1>Transaction voucher</h1>
        <div class="ref">{{ $transaction->reference }}</div>

        <div class="meta">
            <div class="meta-grid">
                <div class="row"><dt>Type</dt><dd>{{ $transaction->type?->getLabel() }}</dd></div>
                <div class="row"><dt>Status</dt><dd>{{ $transaction->status?->getLabel() }}</dd></div>
                <div class="row"><dt>Amount</dt><dd>{{ $transaction->amount?->formatTo('en_US') }}</dd></div>
                <div class="row"><dt>Account</dt><dd>{{ $transaction->account?->reference ?? '—' }}</dd></div>
                <div class="row"><dt>Initiated by</dt><dd>{{ $transaction->initiatedBy?->name ?? '—' }}</dd></div>
                <div class="row"><dt>Approved by</dt><dd>{{ $transaction->approvedBy?->name ?? '—' }}</dd></div>
                <div class="row"><dt>Payment method</dt><dd>{{ $transaction->payment_method ?? '—' }}</dd></div>
                <div class="row"><dt>Bank reference</dt><dd>{{ $transaction->bank_reference ?? '—' }}</dd></div>
            </div>
        </div>

        <table>
            <thead>
                <tr><th>Account</th><th>Direction</th><th class="right">Amount</th></tr>
            </thead>
            <tbody>
                @foreach ($transaction->lines as $line)
                    <tr>
                        <td>{{ $line->account?->reference }} <span class="ref">{{ $line->account?->name }}</span></td>
                        <td>{{ ucfirst($line->direction->value) }}</td>
                        <td class="right">{{ $line->amount?->formatTo('en_US') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($transaction->description)
            <p class="meta">{{ $transaction->description }}</p>
        @endif

        <button class="noprint" onclick="window.print()" style="margin-top:24px;padding:8px 16px;cursor:pointer;">Print</button>
    </div>
</body>
</html>
