<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trial Balance — {{ $asOf->format('F Y') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 12px;
            color: #111;
            padding: 32px;
            max-width: 800px;
            margin: 0 auto;
        }
        .actions { text-align: right; margin-bottom: 16px; }
        .actions button {
            font: inherit;
            font-size: 13px;
            padding: 6px 18px;
            border: 1px solid #333;
            background: #f5f5f5;
            border-radius: 4px;
            cursor: pointer;
        }
        header { text-align: center; margin-bottom: 20px; }
        header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        header .agency-meta { font-size: 11px; margin-top: 2px; }
        header .report-title { font-size: 14px; font-weight: bold; margin-top: 14px; letter-spacing: 1px; }
        header .report-params { font-size: 12px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 4px 8px; }
        th { background: #eee; text-align: center; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        td.code { font-family: 'Courier New', monospace; white-space: nowrap; }
        tfoot td { font-weight: bold; background: #f5f5f5; }
        .empty { text-align: center; color: #555; padding: 16px; }
        .signatures { margin-top: 56px; display: table; width: 100%; table-layout: fixed; }
        .sig { display: table-cell; width: 50%; padding: 0 24px; vertical-align: top; }
        .sig .caption { font-size: 11px; }
        .sig .line { margin-top: 44px; border-top: 1px solid #333; padding-top: 4px; text-align: center; }
        .sig .name { font-weight: bold; text-transform: uppercase; }
        .sig .title { font-size: 11px; }
        @media print {
            body { padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Print</button>
    </div>

    <header>
        <div class="agency-name">{{ $agency?->agency_name ?? 'Agency Name' }}</div>
        @if ($agency?->address)
            <div class="agency-meta">{{ $agency->address }}</div>
        @endif
        @if ($agency?->agency_code)
            <div class="agency-meta">Agency Code: {{ $agency->agency_code }}</div>
        @endif
        <div class="report-title">TRIAL BALANCE</div>
        <div class="report-params">As of {{ $asOf->format('F j, Y') }}</div>
        <div class="report-params">
            Fund Cluster: {{ $fundCluster ? $fundCluster->code.' — '.$fundCluster->name : '—' }}
        </div>
    </header>

    <table>
        <thead>
            <tr>
                <th style="width: 18%">Account Code</th>
                <th>Account Title</th>
                <th style="width: 17%">Debit</th>
                <th style="width: 17%">Credit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="code">{{ $row['code'] }}</td>
                    <td>{{ $row['title'] }}</td>
                    <td class="num">{{ bccomp($row['debit'], '0.00', 2) === 1 ? number_format((float) $row['debit'], 2) : '' }}</td>
                    <td class="num">{{ bccomp($row['credit'], '0.00', 2) === 1 ? number_format((float) $row['credit'], 2) : '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="empty">No posted transactions as of {{ $asOf->format('F Y') }}.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" style="text-align: center">TOTALS</td>
                <td class="num">{{ number_format((float) $totals['debit'], 2) }}</td>
                <td class="num">{{ number_format((float) $totals['credit'], 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="signatures">
        <div class="sig">
            <div class="caption">Prepared by:</div>
            <div class="line">
                <div class="name">&nbsp;</div>
                <div class="title">Accounting Staff</div>
            </div>
        </div>
        <div class="sig">
            <div class="caption">Certified Correct:</div>
            <div class="line">
                <div class="name">{{ $agency?->chief_accountant ?? '' }}&nbsp;</div>
                <div class="title">Chief Accountant</div>
            </div>
        </div>
    </div>
</body>
</html>
