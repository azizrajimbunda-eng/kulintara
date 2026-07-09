<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report of Collections and Deposits</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', Georgia, serif; font-size: 12px; color: #111; padding: 24px; }
        .sheet { max-width: 900px; margin: 0 auto; }
        .agency-header { text-align: center; margin-bottom: 12px; }
        .agency-header .republic { font-size: 12px; }
        .agency-header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 11px; }
        .doc-title { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 1px; margin: 10px 0 2px; }
        .period { text-align: center; font-size: 12px; margin-bottom: 14px; }
        table.rows { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.rows th, table.rows td { border: 1px solid #111; padding: 4px 6px; }
        table.rows th { font-size: 10px; text-transform: uppercase; background: #f0f0f0; text-align: left; }
        table.rows td.amount, table.rows th.amount { text-align: right; white-space: nowrap; }
        table.rows td.center { text-align: center; }
        .summary { width: 320px; margin-left: auto; border-collapse: collapse; margin-bottom: 24px; }
        .summary td { padding: 4px 6px; border-bottom: 1px solid #999; }
        .summary td.amount { text-align: right; white-space: nowrap; font-weight: bold; }
        .summary tr.grand td { border-top: 2px solid #111; border-bottom: 3px double #111; font-weight: bold; }
        .signatures { display: flex; justify-content: space-between; margin-top: 36px; gap: 24px; }
        .sig-block { width: 260px; text-align: center; }
        .sig-line { border-top: 1px solid #111; margin-top: 36px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 12px; }
        .sig-title { font-size: 11px; color: #444; }
        .certify { font-size: 11px; text-align: left; margin-bottom: 6px; }
        .print-actions { text-align: center; margin: 16px auto; max-width: 900px; }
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

        <div class="doc-title">REPORT OF COLLECTIONS AND DEPOSITS</div>
        <div class="period">
            For the period {{ \Carbon\Carbon::parse($filters['date_from'])->format('F j, Y') }}
            to {{ \Carbon\Carbon::parse($filters['date_to'])->format('F j, Y') }}
            @if ($fundCluster)
                &mdash; Fund Cluster {{ $fundCluster->code }} ({{ $fundCluster->name }})
            @endif
        </div>

        <table class="rows">
            <thead>
                <tr>
                    <th>OR No.</th>
                    <th>Date</th>
                    <th>Payer</th>
                    <th>Nature of Collection</th>
                    <th class="amount">Amount</th>
                    <th>Status</th>
                    <th>Deposit No.</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>{{ $row['or_no'] }}</td>
                        <td class="center">{{ \Carbon\Carbon::parse($row['date'])->format('m/d/Y') }}</td>
                        <td>{{ $row['payer_name'] }}</td>
                        <td>{{ $row['nature'] ?? '—' }}</td>
                        <td class="amount">{{ number_format((float) $row['amount'], 2) }}</td>
                        <td class="center" style="text-transform: capitalize;">{{ $row['status'] }}</td>
                        <td>{{ $row['deposit_no'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center;">No collections in the selected period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="summary">
            <tr>
                <td>Total Collections</td>
                <td class="amount">&#8369;{{ number_format((float) $totals['collections'], 2) }}</td>
            </tr>
            <tr>
                <td>Total Deposited</td>
                <td class="amount">&#8369;{{ number_format((float) $totals['deposited'], 2) }}</td>
            </tr>
            <tr class="grand">
                <td>Undeposited Balance</td>
                <td class="amount">&#8369;{{ number_format((float) $totals['undeposited'], 2) }}</td>
            </tr>
        </table>

        <div class="signatures">
            <div class="sig-block">
                <div class="certify">
                    I hereby certify that the foregoing is a true and correct report of all collections
                    and deposits for the period stated above.
                </div>
                <div class="sig-line">{{ $collectingOfficer?->name ?? '' }}</div>
                <div class="sig-title">Collecting Officer</div>
            </div>
            <div class="sig-block">
                <div class="sig-line">{{ $agency?->chief_accountant ?? '' }}</div>
                <div class="sig-title">Chief Accountant</div>
            </div>
        </div>
    </div>
</body>
</html>
