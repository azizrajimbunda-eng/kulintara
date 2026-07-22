<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ORS {{ $ors->ors_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 12px;
            color: #000;
            background: #f3f4f6;
            padding: 24px;
        }
        .sheet {
            background: #fff;
            max-width: 8.5in;
            margin: 0 auto;
            padding: 0.6in 0.5in;
            border: 1px solid #d1d5db;
        }
        .toolbar { max-width: 8.5in; margin: 0 auto 16px; text-align: right; }
        .toolbar button {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            padding: 8px 20px;
            background: #1d4ed8;
            color: #fff;
            border: 0;
            border-radius: 4px;
            cursor: pointer;
        }
        .toolbar button:hover { background: #1e40af; }
        .form-title { text-align: right; font-size: 10px; font-style: italic; margin-bottom: 8px; }
        .agency-header { text-align: center; margin-bottom: 14px; }
        .agency-header .republic { font-size: 11px; }
        .agency-header .agency-name { font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 10px; }
        .doc-title { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: 1px; margin: 12px 0; text-transform: uppercase; }
        table.meta, table.body-table { width: 100%; border-collapse: collapse; }
        table.meta td, table.meta th, table.body-table td, table.body-table th { border: 1px solid #000; padding: 5px 7px; vertical-align: top; }
        table.meta .label { font-size: 9px; text-transform: uppercase; color: #333; display: block; }
        table.meta .value { font-weight: bold; }
        table.body-table th { background: #eee; text-align: center; font-size: 11px; }
        table.body-table td.amount { text-align: right; white-space: nowrap; }
        table.body-table td.code { text-align: center; white-space: nowrap; }
        table.body-table .total-row td { font-weight: bold; }
        .filler td { height: 22px; border-left: 1px solid #000; border-right: 1px solid #000; border-top: 0; border-bottom: 0; }
        table.signatures { width: 100%; border-collapse: collapse; margin-top: 0; }
        table.signatures td { border: 1px solid #000; padding: 6px 8px; width: 50%; vertical-align: top; }
        .sig-caption { font-size: 10px; font-weight: bold; }
        .sig-body { font-size: 10px; margin-top: 4px; }
        .sig-name { margin-top: 34px; text-align: center; font-weight: bold; text-transform: uppercase; border-bottom: 1px solid transparent; }
        .sig-role { text-align: center; font-size: 10px; }
        .sig-meta { margin-top: 8px; font-size: 10px; }
        .status-note { margin-top: 10px; font-size: 10px; font-style: italic; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: 0; max-width: none; padding: 0.25in; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
    </div>

    <div class="sheet">
        <div class="form-title">Appendix 11 &mdash; Obligation Request and Status</div>

        <div class="agency-header">
            <div class="republic">Republic of the Philippines</div>
            <div class="republic">Bangsamoro Autonomous Region in Muslim Mindanao</div>
            <div class="agency-name">{{ $agency?->agency_name ?? 'Agency Name Not Set' }}</div>
            @if ($agency?->address)
                <div class="agency-address">{{ $agency->address }}</div>
            @endif
        </div>

        <div class="doc-title">Obligation Request and Status</div>

        <table class="meta">
            <tr>
                <td style="width: 60%;">
                    <span class="label">Entity Name</span>
                    <span class="value">{{ $agency?->agency_name ?? '—' }}</span>
                </td>
                <td style="width: 40%;">
                    <span class="label">Fund Cluster</span>
                    <span class="value">{{ $ors->fundCluster?->code }} &mdash; {{ $ors->fundCluster?->name }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Serial No.</span>
                    <span class="value">{{ $ors->ors_no }}</span>
                </td>
                <td>
                    <span class="label">Date</span>
                    <span class="value">{{ $ors->date?->format('F j, Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Payee</span>
                    <span class="value">{{ $ors->payee?->name ?? '—' }}</span>
                </td>
                <td>
                    <span class="label">Office</span>
                    <span class="value">{{ $ors->office ?: '—' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="label">Address</span>
                    <span class="value">{{ $ors->address ?: '—' }}</span>
                </td>
            </tr>
        </table>

        <table class="body-table" style="border-top: 0;">
            <thead>
                <tr>
                    <th style="width: 50%;">Particulars</th>
                    <th style="width: 15%;">UACS Object Code</th>
                    <th style="width: 20%;">Account Title</th>
                    <th style="width: 15%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ors->lines as $line)
                    <tr>
                        @if ($loop->first)
                            <td rowspan="{{ $ors->lines->count() }}">{{ $ors->particulars }}</td>
                        @endif
                        <td class="code">{{ $line->account?->code }}</td>
                        <td>{{ $line->account?->title }}</td>
                        <td class="amount">{{ number_format((float) $line->amount, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">TOTAL</td>
                    <td class="amount">&#8369;{{ number_format((float) $ors->total_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="signatures" style="border-top: 0;">
            <tr>
                <td>
                    <div class="sig-caption">A. Requested by:</div>
                    <div class="sig-body">Certified: Charges to appropriation/allotment are necessary, lawful and under my direct supervision; and supporting documents valid, proper and legal.</div>
                    <div class="sig-name">{{ $ors->requestedBy?->name ?? '' }}</div>
                    <div class="sig-role">Signature over Printed Name of Requesting Officer</div>
                    <div class="sig-meta">
                        Position: {{ $ors->office ?: '_______________________' }}<br>
                        Date: {{ $ors->date?->format('F j, Y') }}
                    </div>
                </td>
                <td>
                    <div class="sig-caption">B. Certified:</div>
                    <div class="sig-body">Allotment available and obligated for the purpose/adjustment necessary as indicated above.</div>
                    <div class="sig-name">&nbsp;</div>
                    <div class="sig-role">Signature over Printed Name of Head, Budget Division/Unit</div>
                    <div class="sig-meta">
                        Position: Budget Officer<br>
                        Date: _______________________
                    </div>
                </td>
            </tr>
        </table>

        <div class="status-note">
            Status: <strong style="text-transform: uppercase;">{{ $ors->status }}</strong>
            &mdash; generated by the Kulintara Unified Accounting System on {{ now()->format('F j, Y g:i A') }}.
        </div>
    </div>
</body>
</html>
