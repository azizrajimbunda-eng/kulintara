<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Deposit {{ $deposit->deposit_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Times New Roman', Georgia, serif; font-size: 13px; color: #111; padding: 24px; }
        .sheet { max-width: 700px; margin: 0 auto; border: 1px solid #111; padding: 20px 24px; }
        .agency-header { text-align: center; margin-bottom: 12px; }
        .agency-header .republic { font-size: 12px; }
        .agency-header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 11px; }
        .doc-title { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 1px; margin: 10px 0 4px; }
        .doc-no { text-align: center; font-size: 16px; font-weight: bold; margin-bottom: 12px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta td { padding: 3px 4px; vertical-align: top; }
        .meta .label { width: 130px; font-size: 11px; text-transform: uppercase; color: #444; }
        .meta .value { border-bottom: 1px solid #999; }
        table.ors { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.ors th, table.ors td { border: 1px solid #111; padding: 5px 8px; }
        table.ors th { font-size: 11px; text-transform: uppercase; background: #f0f0f0; text-align: left; }
        table.ors td.amount, table.ors th.amount { text-align: right; white-space: nowrap; }
        table.ors tr.total td { font-weight: bold; }
        .status-line { font-size: 12px; margin-bottom: 16px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 36px; gap: 24px; }
        .sig-block { width: 240px; text-align: center; }
        .sig-line { border-top: 1px solid #111; margin-top: 36px; padding-top: 4px; font-weight: bold; text-transform: uppercase; font-size: 12px; }
        .sig-title { font-size: 11px; color: #444; }
        .print-actions { text-align: center; margin: 16px auto; max-width: 700px; }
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

        <div class="doc-title">DEPOSIT SLIP SUMMARY</div>
        <div class="doc-no">{{ $deposit->deposit_no }}</div>

        <table class="meta">
            <tr>
                <td class="label">Date</td>
                <td class="value">{{ $deposit->date->format('F j, Y') }}</td>
                <td class="label">Status</td>
                <td class="value" style="text-transform: capitalize;">{{ $deposit->status }}</td>
            </tr>
            <tr>
                <td class="label">Bank Account</td>
                <td class="value" colspan="3">
                    {{ $deposit->bankAccount?->name }} — {{ $deposit->bankAccount?->bank_name }}
                    ({{ $deposit->bankAccount?->account_no }})
                </td>
            </tr>
            <tr>
                <td class="label">Fund Cluster</td>
                <td class="value">
                    {{ $deposit->bankAccount?->fundCluster?->code }} — {{ $deposit->bankAccount?->fundCluster?->name }}
                </td>
                <td class="label">Deposit Slip No.</td>
                <td class="value">{{ $deposit->reference ?? '—' }}</td>
            </tr>
        </table>

        <table class="ors">
            <thead>
                <tr>
                    <th>OR No.</th>
                    <th>Date</th>
                    <th>Payer</th>
                    <th class="amount">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($deposit->officialReceipts as $receipt)
                    <tr>
                        <td>{{ $receipt->or_no }}</td>
                        <td>{{ $receipt->date->format('m/d/Y') }}</td>
                        <td>{{ $receipt->payer_name }}</td>
                        <td class="amount">{{ number_format((float) $receipt->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center;">No official receipts attached.</td>
                    </tr>
                @endforelse
                <tr class="total">
                    <td colspan="3">TOTAL DEPOSIT</td>
                    <td class="amount">&#8369;{{ number_format((float) $deposit->total_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="signatures">
            <div class="sig-block">
                <div class="sig-line">{{ $deposit->preparedBy?->name ?? '' }}</div>
                <div class="sig-title">Prepared by / Collecting Officer</div>
            </div>
            <div class="sig-block">
                <div class="sig-line">{{ $agency?->chief_accountant ?? '' }}</div>
                <div class="sig-title">Chief Accountant</div>
            </div>
        </div>
    </div>
</body>
</html>
