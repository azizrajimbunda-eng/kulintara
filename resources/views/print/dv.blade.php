<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Disbursement Voucher {{ $dv->dv_no }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Georgia, serif;
            font-size: 12px;
            color: #111;
            background: #f3f4f6;
            padding: 24px;
        }
        .sheet {
            background: #fff;
            max-width: 8.5in;
            margin: 0 auto;
            padding: 32px 36px;
            border: 1px solid #d1d5db;
        }
        .form-tag { font-size: 10px; font-style: italic; text-align: right; }
        .agency-header { text-align: center; margin-bottom: 8px; }
        .agency-header .republic { font-size: 11px; }
        .agency-header .agency-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .agency-header .agency-address { font-size: 11px; }
        .doc-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin: 10px 0;
        }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 4px 6px; vertical-align: top; }
        table.grid th { font-weight: bold; text-align: left; background: #f0f0f0; }
        .label { font-size: 9px; text-transform: uppercase; color: #333; display: block; }
        .value { font-size: 12px; font-weight: bold; }
        .amount { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .totals-row td { font-weight: bold; }
        .mode-box { display: inline-block; margin-right: 18px; }
        .checkbox {
            display: inline-block;
            width: 11px; height: 11px;
            border: 1px solid #111;
            text-align: center;
            line-height: 11px;
            font-size: 10px;
            margin-right: 4px;
            vertical-align: -1px;
        }
        .sig-box { min-height: 96px; }
        .sig-box .box-letter { font-weight: bold; }
        .sig-line { margin-top: 34px; text-align: center; }
        .sig-line .name { font-weight: bold; text-transform: uppercase; border-top: 1px solid #111; display: inline-block; padding: 2px 24px 0; min-width: 200px; }
        .sig-line .position { font-size: 10px; }
        .muted { color: #555; }
        .print-btn {
            display: block;
            margin: 0 auto 16px;
            padding: 8px 24px;
            font-size: 14px;
            font-family: inherit;
            background: #1d4ed8;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .print-btn:hover { background: #1e40af; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; max-width: none; padding: 0.25in; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <button type="button" class="print-btn" onclick="window.print()">Print</button>

    <div class="sheet">
        <div class="form-tag">Appendix 32</div>

        <div class="agency-header">
            <div class="republic">Republic of the Philippines</div>
            <div class="republic">Bangsamoro Autonomous Region in Muslim Mindanao</div>
            <div class="agency-name">{{ $agency?->agency_name ?? 'Agency Name' }}</div>
            @if ($agency?->address)
                <div class="agency-address">{{ $agency->address }}</div>
            @endif
        </div>

        <div class="doc-title">Disbursement Voucher</div>

        {{-- Header block: fund cluster / DV no / date --}}
        <table class="grid">
            <tr>
                <td style="width: 40%;">
                    <span class="label">Fund Cluster</span>
                    <span class="value">{{ $dv->fundCluster?->code }} — {{ $dv->fundCluster?->name }}</span>
                </td>
                <td style="width: 30%;">
                    <span class="label">DV No.</span>
                    <span class="value">{{ $dv->dv_no }}</span>
                </td>
                <td style="width: 30%;">
                    <span class="label">Date</span>
                    <span class="value">{{ $dv->date?->format('F d, Y') }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="label">Mode of Payment</span>
                    @foreach (['check' => 'Check', 'ada' => 'ADA', 'cash' => 'Cash'] as $mode => $modeLabel)
                        <span class="mode-box">
                            <span class="checkbox">{{ $dv->mode_of_payment === $mode ? 'X' : '' }}</span>{{ $modeLabel }}
                        </span>
                    @endforeach
                </td>
                <td>
                    <span class="label">ORS No.</span>
                    <span class="value">{{ $dv->obligationRequest?->ors_no ?? '—' }}</span>
                </td>
                <td>
                    <span class="label">Status</span>
                    <span class="value" style="text-transform: uppercase;">{{ str_replace('_', ' ', $dv->status) }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <span class="label">Payee</span>
                    <span class="value">{{ $dv->payee?->name }}</span>
                </td>
                <td>
                    <span class="label">TIN / Employee No.</span>
                    <span class="value">{{ $dv->payee?->tin ?? '—' }}</span>
                </td>
            </tr>
            <tr>
                <td colspan="3">
                    <span class="label">Address</span>
                    <span class="value">{{ $dv->payee?->address ?? '—' }}</span>
                </td>
            </tr>
        </table>

        {{-- Particulars and charges --}}
        <table class="grid" style="margin-top: -1px;">
            <tr>
                <th style="width: 55%;">Particulars</th>
                <th style="width: 25%;">Account (UACS Code)</th>
                <th style="width: 20%;" class="amount">Amount</th>
            </tr>
            <tr>
                <td rowspan="{{ max($dv->lines->count(), 1) + 1 }}">{{ $dv->particulars }}</td>
                @if ($dv->lines->isEmpty())
                    <td class="muted">—</td>
                    <td class="amount">—</td>
                @else
                    <td>{{ $dv->lines->first()->account?->title }} ({{ $dv->lines->first()->account?->code }})</td>
                    <td class="amount">{{ number_format((float) $dv->lines->first()->amount, 2) }}</td>
                @endif
            </tr>
            @foreach ($dv->lines->slice(1) as $line)
                <tr>
                    <td>{{ $line->account?->title }} ({{ $line->account?->code }})</td>
                    <td class="amount">{{ number_format((float) $line->amount, 2) }}</td>
                </tr>
            @endforeach
            <tr class="totals-row">
                <td class="amount">Gross Amount</td>
                <td class="amount">{{ number_format((float) $dv->gross_amount, 2) }}</td>
            </tr>
            @foreach ($dv->deductions as $deduction)
                <tr>
                    <td class="amount muted">Less:</td>
                    <td>{{ $deduction->description }} — {{ $deduction->account?->title }} ({{ $deduction->account?->code }})</td>
                    <td class="amount">({{ number_format((float) $deduction->amount, 2) }})</td>
                </tr>
            @endforeach
            <tr class="totals-row">
                <td class="amount" colspan="2">Total Deductions</td>
                <td class="amount">({{ number_format((float) $dv->total_deductions, 2) }})</td>
            </tr>
            <tr class="totals-row">
                <td class="amount" colspan="2">NET AMOUNT DUE</td>
                <td class="amount">&#8369;{{ number_format((float) $dv->net_amount, 2) }}</td>
            </tr>
        </table>

        {{-- Boxes A-D signature blocks --}}
        <table class="grid" style="margin-top: -1px;">
            <tr>
                <td class="sig-box" style="width: 50%;">
                    <div><span class="box-letter">A.</span> Certified: Expenses/Cash Advance necessary, lawful and incurred under my direct supervision</div>
                    <div class="sig-line">
                        <span class="name">&nbsp;</span>
                        <div class="position">Head, Requesting Office / Authorized Representative</div>
                    </div>
                </td>
                <td class="sig-box" style="width: 50%;">
                    <div><span class="box-letter">B.</span> Certified: Supporting documents complete and amount claimed proper; <strong>Cash available</strong></div>
                    <div class="sig-line">
                        <span class="name">{{ $dv->certifiedBy?->name ?? '' }}&nbsp;</span>
                        <div class="position">{{ $agency?->chief_accountant ? 'Chief Accountant: '.$agency->chief_accountant : 'Chief Accountant' }}</div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="sig-box">
                    <div><span class="box-letter">C.</span> Approved for Payment</div>
                    <div class="sig-line">
                        <span class="name">{{ $dv->approvedBy?->name ?? ($agency?->head_of_agency ?? '') }}&nbsp;</span>
                        <div class="position">{{ $agency?->head_position ?? 'Head of Agency / Authorized Official' }}</div>
                    </div>
                </td>
                <td class="sig-box">
                    <div><span class="box-letter">D.</span> Received Payment</div>
                    <table style="width: 100%; margin-top: 6px; border-collapse: collapse; font-size: 11px;">
                        <tr>
                            <td style="padding: 2px 4px;"><span class="label">Payee / Signature</span><span class="value">{{ $dv->payee?->name }}</span></td>
                            <td style="padding: 2px 4px;"><span class="label">Date</span><span class="value">{{ $dv->payment_date?->format('m/d/Y') ?? '—' }}</span></td>
                        </tr>
                        <tr>
                            <td style="padding: 2px 4px;">
                                <span class="label">Check / ADA / OR No.</span>
                                <span class="value">{{ $dv->payment_reference ?? '—' }}</span>
                            </td>
                            <td style="padding: 2px 4px;">
                                <span class="label">Bank Account</span>
                                <span class="value">{{ $dv->bankAccount?->name ?? '—' }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="padding: 2px 4px;">
                                <span class="label">JEV No.</span>
                                <span class="value">{{ $dv->journalEntryVoucher?->jev_no ?? '—' }}</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
