<?php

namespace App\Http\Controllers\Collections;

use App\Http\Controllers\Controller;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Models\OfficialReceipt;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RcdController extends Controller
{
    public function index(Request $request): Response
    {
        $report = $this->buildReport($request);

        return Inertia::render('collections/Rcd', [
            'rows' => $report['rows'],
            'totals' => $report['totals'],
            'filters' => $report['filters'],
            'fundClusters' => FundCluster::query()->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function print(Request $request): View
    {
        $report = $this->buildReport($request);

        $fundCluster = ($report['filters']['fund_cluster_id'] ?? null)
            ? FundCluster::find($report['filters']['fund_cluster_id'])
            : null;

        return view('print.rcd', [
            'rows' => $report['rows'],
            'totals' => $report['totals'],
            'filters' => $report['filters'],
            'fundCluster' => $fundCluster,
            'agency' => AgencyProfile::first(),
            'collectingOfficer' => $request->user(),
        ]);
    }

    /**
     * Build the Report of Collections and Deposits rows and totals.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     totals: array{collections: string, deposited: string, undeposited: string},
     *     filters: array{date_from: string, date_to: string, fund_cluster_id: int|null}
     * }
     */
    private function buildReport(Request $request): array
    {
        $dateFrom = $request->query('date_from') ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->query('date_to') ?: now()->endOfMonth()->toDateString();
        $fundClusterId = $request->query('fund_cluster_id') ?: null;

        $receipts = OfficialReceipt::query()
            ->with(['lines.account', 'deposit', 'fundCluster'])
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->when($fundClusterId, fn ($query, $value) => $query->where('fund_cluster_id', $value))
            ->orderBy('date')
            ->orderBy('or_no')
            ->get();

        $totalCollections = '0.00';
        $totalDeposited = '0.00';

        $rows = $receipts->map(function (OfficialReceipt $receipt) use (&$totalCollections, &$totalDeposited): array {
            if ($receipt->status === 'issued') {
                $totalCollections = bcadd($totalCollections, (string) $receipt->total_amount, 2);

                if ($receipt->deposit_id !== null) {
                    $totalDeposited = bcadd($totalDeposited, (string) $receipt->total_amount, 2);
                }
            }

            return [
                'id' => $receipt->id,
                'or_no' => $receipt->or_no,
                'date' => $receipt->date->toDateString(),
                'payer_name' => $receipt->payer_name,
                'nature' => $receipt->lines->first()?->account?->title,
                'amount' => (string) $receipt->total_amount,
                'status' => $receipt->status,
                'deposit_no' => $receipt->deposit?->deposit_no,
                'fund_cluster' => $receipt->fundCluster?->code,
            ];
        })->values()->all();

        return [
            'rows' => $rows,
            'totals' => [
                'collections' => $totalCollections,
                'deposited' => $totalDeposited,
                'undeposited' => bcsub($totalCollections, $totalDeposited, 2),
            ],
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'fund_cluster_id' => $fundClusterId ? (int) $fundClusterId : null,
            ],
        ];
    }
}
