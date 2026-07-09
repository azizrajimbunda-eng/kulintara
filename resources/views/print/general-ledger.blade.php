<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>General Ledger — {{ $account?->code ?? 'No account' }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 12px;
            color: #111;
            padding: 32px;
            max-width: 900px;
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
        th, td { border: 1px solid #333; padding: 4px 8px; vertical-align: top; }
        th { background: #eee; text-align: center; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        td.code { font-family: 'Courier New', monospace; white-space: nowrap; }
        tr.beginning td { background: #fafafa; font-style: italic; }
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
        <div class="report-title">GENERAL LEDGER</div>
        @if ($account)
            <div class="report-params">Account: {{ $account->code }} — {{ $account->title }} ({{ ucfirst($account->normal_balance) }} normal)</div>
        @else
            <div class="report-params">Account: —</div>
        @endif
        <div class="report-params">
            Fund Cluster: {{ $fundCluster ? $fundCluster->code.' — '.$fundCluster->name : '—' }}
        </div>
        <div class="report-params">Period: {{ $dateFrom->format('F j, Y') }} to {{ $dateTo->format('F j, Y') }}</div>
    </header>

    @if ($account)
        <table>
            <thead>
                <tr>
                    <th style="width: 11%">Date</th>
                    <th style="width: 15%">JEV No.</th>
                    <th>Particulars</th>
                    <th style="width: 13%">Debit</th>
                    <th style="width: 13%">Credit</th>
                    <th style="width: 13%">Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr class="beginning">
                    <td colspan="3">Beginning balance</td>
                    <td class="num"></td>
                    <td class="num"></td>
                    <td class="num">{{ number_format((float) $ledger['beginning_balance'], 2) }}</td>
                </tr>
                @forelse ($ledger['entries'] as $entry)
                    <tr>
                        <td>{{ $entry['date'] }}</td>
                        <td class="code">{{ $entry['jev_no'] }}</td>
                        <td>{{ $entry['particulars'] }}</td>
                        <td class="num">{{ bccomp($entry['debit'], '0.00', 2) === 1 ? number_format((float) $entry['debit'], 2) : '' }}</td>
                        <td class="num">{{ bccomp($entry['credit'], '0.00', 2) === 1 ? number_format((float) $entry['credit'], 2) : '' }}</td>
                        <td class="num">{{ number_format((float) $entry['balance'], 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No posted entries for this account within the selected period.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right">TOTALS / ENDING BALANCE</td>
                    <td class="num">{{ number_format((float) $ledger['totals']['debit'], 2) }}</td>
                    <td class="num">{{ number_format((float) $ledger['totals']['credit'], 2) }}</td>
                    <td class="num">{{ number_format((float) $ledger['ending_balance'], 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <p class="empty">No account selected.</p>
    @endif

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
