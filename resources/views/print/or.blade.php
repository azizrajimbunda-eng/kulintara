<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Official Receipt {{ $or->or_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', Georgia, serif; font-size: 13px; color: #111; padding: 24px; }
        .sheet { max-width: 620px; margin: 0 auto; border: 1px solid #111; padding: 20px 24px; }
        .agency-header { text-align: center; margin-bottom: 12px; }
        .agency-header .republic { font-size: 12px; }
        .agency-header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 11px; }
        .doc-title { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 1px; margin: 10px 0 4px; }
        .or-no { text-align: center; font-size: 18px; font-weight: bold; color: #8b0000; margin-bottom: 12px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 3px 4px; vertical-align: top; }
        .meta .label { width: 120px; font-size: 11px; text-transform: uppercase; color: #444; }
        .meta .value { border-bottom: 1px solid #999; }
        table.lines { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.lines th, table.lines td { border: 1px solid #111; padding: 5px 8px; }
        table.lines th { font-size: 11px; text-transform: uppercase; background: #f0f0f0; text-align: left; }
        table.lines td.amount, table.lines th.amount { text-align: right; white-space: nowrap; }
        table.lines tr.total td { font-weight: bold; }
        .mode { margin-bottom: 20px; font-size: 12px; }
        .mode strong { text-transform: capitalize; }
        .cancelled-stamp { text-align: center; color: #8b0000; border: 2px solid #8b0000; font-weight: bold; font-size: 15px; letter-spacing: 3px; padding: 4px; margin-bottom: 12px; }
        .signatures { display: flex; justify-content: flex-end; margin-top: 36px; }
        .sig-block { width: 240px; text-align: center; }
        .sig-line { border-top: 1px solid #111; margin-top: 36px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 12px; }
        .sig-title { font-size: 11px; color: #444; }
        .print-actions { text-align: center; margin: 16px auto; max-width: 620px; }
        .print-actions button { padding: 8px 24px; font-size: 14px; cursor: pointer; }
        @media print {
            body { padding: 0; }
            .print-actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button type="button" onclick="window.print()">Print</button>
    </div>

    <div class="sheet">
        <div class="agency-header">
            <div class="republic">Republic of the Philippines</div>
            <div class="republic">Bangsamoro Autonomous Region in Muslim Mindanao</div>
            <div class="agency-name">{{ $agency?->agency_name ?? 'Agency Name' }}</div>
            @if ($agency?->address)
                <div class="agency-address">{{ $agency->address }}</div>
            @endif
        </div>

        <div class="doc-title">OFFICIAL RECEIPT</div>
        <div class="or-no">No. {{ $or->or_no }}</div>

        @if ($or->status === 'cancelled')
            <div class="cancelled-stamp">CANCELLED</div>
        @endif

        <table class="meta">
            <tr>
                <td class="label">Date</td>
                <td class="value">{{ $or->date->format('F j, Y') }}</td>
                <td class="label">Fund Cluster</td>
                <td class="value">{{ $or->fundCluster?->code }} — {{ $or->fundCluster?->name }}</td>
            </tr>
            <tr>
                <td class="label">Payer</td>
                <td class="value" colspan="3">{{ $or->payer_name }}</td>
            </tr>
            @if ($or->payer_address)
                <tr>
                    <td class="label">Address</td>
                    <td class="value" colspan="3">{{ $or->payer_address }}</td>
                </tr>
            @endif
        </table>

        <table class="lines">
            <thead>
                <tr>
                    <th>Nature of Collection</th>
                    <th class="amount">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($or->lines as $line)
                    <tr>
                        <td>{{ $line->account?->code }} — {{ $line->account?->title }}</td>
                        <td class="amount">{{ number_format((float) $line->amount, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td>TOTAL</td>
                    <td class="amount">&#8369;{{ number_format((float) $or->total_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="mode">
            Mode of collection: <strong>{{ $or->mode }}</strong>
            @if ($or->mode === 'check' && $or->check_details)
                — {{ $or->check_details }}
            @endif
        </div>

        <div class="signatures">
            <div class="sig-block">
                <div class="sig-line">{{ $or->collectingOfficer?->name ?? '' }}</div>
                <div class="sig-title">Collecting Officer</div>
            </div>
        </div>
    </div>
</body>
</html>
