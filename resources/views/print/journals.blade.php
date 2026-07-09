<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $journalTitle }} — {{ $period->format('F Y') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @page { size: A4 landscape; }
        body {
            font-family: 'Times New Roman', Georgia, serif;
            font-size: 12px;
            color: #111;
            padding: 32px;
            max-width: 1000px;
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
        header .report-title { font-size: 14px; font-weight: bold; margin-top: 14px; letter-spacing: 1px; text-transform: uppercase; }
        header .report-params { font-size: 12px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 4px 8px; vertical-align: top; }
        th { background: #eee; text-align: center; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        td.code { font-family: 'Courier New', monospace; white-space: nowrap; }
        td.jev-total { font-weight: bold; background: #fafafa; }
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
        <div class="report-title">{{ $journalTitle }} ({{ $journalType }})</div>
        <div class="report-params">For the month of {{ $period->format('F Y') }}</div>
        <div class="report-params">
            Fund Cluster: {{ $fundCluster ? $fundCluster->code.' — '.$fundCluster->name : '—' }}
        </div>
    </header>

    <table>
        <thead>
            <tr>
                <th style="width: 9%">Date</th>
                <th style="width: 13%">JEV No.</th>
                <th style="width: 24%">Particulars</th>
                <th style="width: 11%">Account Code</th>
                <th>Account Title</th>
                <th style="width: 11%">Debit</th>
                <th style="width: 11%">Credit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($jevs as $jev)
                @foreach ($jev['lines'] as $line)
                    <tr>
                        @if ($loop->first)
                            <td rowspan="{{ count($jev['lines']) + 1 }}">{{ $jev['date'] }}</td>
                            <td class="code" rowspan="{{ count($jev['lines']) + 1 }}">{{ $jev['jev_no'] }}</td>
                            <td rowspan="{{ count($jev['lines']) + 1 }}">{{ $jev['particulars'] }}</td>
                        @endif
                        <td class="code">{{ $line['account_code'] }}</td>
                        <td>{{ $line['account_title'] }}</td>
                        <td class="num">{{ bccomp($line['debit'], '0.00', 2) === 1 ? number_format((float) $line['debit'], 2) : '' }}</td>
                        <td class="num">{{ bccomp($line['credit'], '0.00', 2) === 1 ? number_format((float) $line['credit'], 2) : '' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="jev-total" colspan="2" style="text-align: right">JEV Total</td>
                    <td class="num jev-total">{{ number_format((float) $jev['total_debit'], 2) }}</td>
                    <td class="num jev-total">{{ number_format((float) $jev['total_credit'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">
                        No posted {{ $journalTitle }} entries for {{ $period->format('F Y') }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align: right">GRAND TOTAL</td>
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
