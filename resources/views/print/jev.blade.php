<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>JEV {{ $jev->jev_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 12px;
            color: #111;
            background: #f3f4f6;
            padding: 24px 12px;
        }
        .toolbar { max-width: 820px; margin: 0 auto 16px; text-align: right; }
        .toolbar button {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            padding: 8px 20px;
            border: 1px solid #374151;
            border-radius: 6px;
            background: #111827;
            color: #fff;
            cursor: pointer;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1.5px solid #111;
            padding: 20px 24px;
        }
        .agency-header { text-align: center; padding-bottom: 12px; }
        .agency-header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 11px; }
        .doc-title { font-size: 14px; font-weight: bold; letter-spacing: 1px; text-align: center; margin: 10px 0 12px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        .meta { border: 1px solid #111; margin-bottom: 0; }
        .meta td { border: 1px solid #111; padding: 5px 8px; vertical-align: top; }
        .meta .label { font-size: 10px; text-transform: uppercase; color: #374151; display: block; }
        .meta .value { font-weight: bold; }
        .particulars { border: 1px solid #111; border-top: 0; padding: 6px 8px; min-height: 40px; }
        .particulars .label { font-size: 10px; text-transform: uppercase; color: #374151; display: block; }
        .lines { border: 1px solid #111; border-top: 0; }
        .lines th, .lines td { border: 1px solid #111; padding: 5px 8px; }
        .lines th { font-size: 11px; text-transform: uppercase; background: #f9fafb; }
        .lines .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .lines .code { white-space: nowrap; }
        .lines tfoot td { font-weight: bold; background: #f9fafb; }
        .status-line { font-size: 11px; margin-top: 8px; color: #374151; }
        .signatures { margin-top: 28px; }
        .signatures td { width: 50%; padding: 0 16px; vertical-align: bottom; }
        .signatures .sig-label { font-size: 10px; text-transform: uppercase; color: #374151; }
        .signatures .sig-name { border-top: 1px solid #111; margin-top: 42px; padding-top: 4px; text-align: center; font-weight: bold; text-transform: uppercase; }
        .signatures .sig-role { text-align: center; font-size: 11px; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar, .no-print { display: none !important; }
            .sheet { max-width: none; border-width: 1.5px; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Print</button>
    </div>

    <div class="sheet">
        <div class="agency-header">
            <div>Republic of the Philippines</div>
            <div class="agency-name">{{ $agency?->agency_name ?? 'Agency Name' }}</div>
            @if ($agency?->address)
                <div class="agency-address">{{ $agency->address }}</div>
            @endif
        </div>

        <div class="doc-title">Journal Entry Voucher</div>

        <table class="meta">
            <tr>
                <td style="width: 30%">
                    <span class="label">Fund Cluster</span>
                    <span class="value">
                        {{ $jev->fundCluster?->code }}@if ($jev->fundCluster) — {{ $jev->fundCluster->name }}@endif
                    </span>
                </td>
                <td style="width: 25%">
                    <span class="label">JEV No.</span>
                    <span class="value">{{ $jev->jev_no }}</span>
                </td>
                <td style="width: 22%">
                    <span class="label">Date</span>
                    <span class="value">{{ $jev->date->format('F j, Y') }}</span>
                </td>
                <td style="width: 23%">
                    <span class="label">Journal</span>
                    <span class="value">
                        @switch($jev->journal_type)
                            @case('GJ') General Journal @break
                            @case('CRJ') Cash Receipts Journal @break
                            @case('CDJ') Cash Disbursements Journal @break
                            @case('CkDJ') Check Disbursements Journal @break
                            @default {{ $jev->journal_type }}
                        @endswitch
                    </span>
                </td>
            </tr>
        </table>

        <div class="particulars">
            <span class="label">Particulars</span>
            {{ $jev->particulars }}
        </div>

        <table class="lines">
            <thead>
                <tr>
                    <th style="width: 12%">Account Code</th>
                    <th>Account Title</th>
                    <th style="width: 22%">Particulars</th>
                    <th style="width: 14%">Debit</th>
                    <th style="width: 14%">Credit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jev->lines as $line)
                    <tr>
                        <td class="code">{{ $line->account?->code }}</td>
                        <td>{{ $line->account?->title }}</td>
                        <td>{{ $line->particulars }}</td>
                        <td class="num">{{ bccomp((string) $line->debit, '0', 2) === 1 ? number_format((float) $line->debit, 2) : '' }}</td>
                        <td class="num">{{ bccomp((string) $line->credit, '0', 2) === 1 ? number_format((float) $line->credit, 2) : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right">TOTAL</td>
                    <td class="num">{{ number_format((float) $totalDebit, 2) }}</td>
                    <td class="num">{{ number_format((float) $totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="status-line">
            Status: <strong style="text-transform: uppercase">{{ $jev->status }}</strong>
            @if ($jev->postedBy)
                · Posted by {{ $jev->postedBy->name }} on {{ $jev->posted_at?->format('F j, Y g:i A') }}
            @endif
        </div>

        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-label">Prepared by:</div>
                    <div class="sig-name">{{ $jev->preparedBy?->name ?? '' }}&nbsp;</div>
                    <div class="sig-role">Signature over printed name</div>
                </td>
                <td>
                    <div class="sig-label">Certified Correct by:</div>
                    <div class="sig-name">{{ $agency?->chief_accountant ?? '' }}&nbsp;</div>
                    <div class="sig-role">Chief Accountant</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
