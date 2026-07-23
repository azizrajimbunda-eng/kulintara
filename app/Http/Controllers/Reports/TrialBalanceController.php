<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Support\Csv;
use App\Support\Decimal;
use Carbon\Carbon;
use Generator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrialBalanceController extends Controller
{
    public function index(Request $request): Response
    {
        [$fundClusters, $fundCluster, $year, $month] = $this->resolveFilters($request);
        $report = $this->buildReport($fundCluster?->id, $year, $month);

        return Inertia::render('reports/TrialBalance', [
            'fundClusters' => $fundClusters,
            'filters' => [
                'fund_cluster_id' => $fundCluster?->id,
                'year' => $year,
                'month' => $month,
            ],
            'rows' => $report['rows'],
            'totals' => $report['totals'],
        ]);
    }

    public function print(Request $request): View
    {
        [, $fundCluster, $year, $month] = $this->resolveFilters($request);
        $report = $this->buildReport($fundCluster?->id, $year, $month);

        return view('print.trial-balance', [
            'agency' => AgencyProfile::first(),
            'fundCluster' => $fundCluster,
            'asOf' => Carbon::create($year, $month, 1)->endOfMonth(),
            'rows' => $report['rows'],
            'totals' => $report['totals'],
        ]);
    }

    /**
     * The same report as a CSV download, so figures can be reconciled in a
     * spreadsheet and the data moved elsewhere without this software.
     *
     * The leading Row Type column distinguishes account lines from the totals
     * line. Without it a SUM or pivot over the amount columns silently counts
     * the totals row as another account and reports double the real figure.
     */
    public function csv(Request $request): StreamedResponse
    {
        [, $fundCluster, $year, $month] = $this->resolveFilters($request);

        // With no active fund cluster buildReport returns zeros, and a CSV of
        // those reads as a real trial balance rather than an absence of
        // context. Matches the general-ledger export.
        if ($fundCluster === null) {
            abort(404, 'Select an active fund cluster before exporting the trial balance.');
        }

        $report = $this->buildReport($fundCluster->id, $year, $month);

        return Csv::download(
            sprintf('trial-balance-%s-%04d-%02d.csv', $fundCluster->code, $year, $month),
            ['Row Type', 'Account Code', 'Account Title', 'Debit', 'Credit'],
            self::reportRows($report),
        );
    }

    /**
     * Yield the export a row at a time rather than building a second full
     * copy of the report beside the one buildReport already holds.
     *
     * @param  array{rows: list<array{code: string, title: string, debit: string, credit: string}>, totals: array{debit: string, credit: string}}  $report
     * @return Generator<int, list<string>>
     */
    private static function reportRows(array $report): Generator
    {
        foreach ($report['rows'] as $row) {
            yield ['detail', $row['code'], $row['title'], $row['debit'], $row['credit']];
        }

        yield ['total', '', 'TOTAL', $report['totals']['debit'], $report['totals']['credit']];
    }

    /**
     * Resolve the active fund clusters plus the validated filter values.
     *
     * @return array{0: Collection<int, FundCluster>, 1: FundCluster|null, 2: int, 3: int}
     */
    private function resolveFilters(Request $request): array
    {
        $fundClusters = FundCluster::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $fundCluster = $fundClusters->firstWhere('id', (int) $request->input('fund_cluster_id'))
            ?? $fundClusters->first();

        $year = (int) ($request->input('year') ?: now()->year);
        $year = max(2000, min(2100, $year));

        $month = (int) ($request->input('month') ?: now()->month);
        $month = max(1, min(12, $month));

        return [$fundClusters, $fundCluster, $year, $month];
    }

    /**
     * Aggregate posted journal entry lines per account as of the end of the
     * given month, splitting the net balance into debit/credit columns.
     *
     * @return array{
     *     rows: list<array{code: string, title: string, debit: string, credit: string}>,
     *     totals: array{debit: string, credit: string}
     * }
     */
    private function buildReport(?int $fundClusterId, int $year, int $month): array
    {
        if ($fundClusterId === null) {
            return ['rows' => [], 'totals' => ['debit' => '0.00', 'credit' => '0.00']];
        }

        $asOf = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $aggregates = DB::table('journal_entry_lines')
            ->join('journal_entry_vouchers', 'journal_entry_vouchers.id', '=', 'journal_entry_lines.journal_entry_voucher_id')
            ->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')
            ->where('journal_entry_vouchers.status', 'posted')
            ->where('journal_entry_vouchers.fund_cluster_id', $fundClusterId)
            ->whereDate('journal_entry_vouchers.date', '<=', $asOf)
            ->groupBy('accounts.id', 'accounts.code', 'accounts.title')
            ->orderBy('accounts.code')
            ->select([
                'accounts.code',
                'accounts.title',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit'),
            ])
            ->get();

        $rows = [];
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($aggregates as $aggregate) {
            $balance = bcsub(
                Decimal::fromAggregate($aggregate->total_debit),
                Decimal::fromAggregate($aggregate->total_credit),
                2
            );

            $comparison = bccomp($balance, '0.00', 2);

            if ($comparison === 0) {
                continue;
            }

            $debit = $comparison === 1 ? $balance : '0.00';
            $credit = $comparison === -1 ? bcsub('0.00', $balance, 2) : '0.00';

            $rows[] = [
                'code' => $aggregate->code,
                'title' => $aggregate->title,
                'debit' => $debit,
                'credit' => $credit,
            ];

            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);
        }

        return [
            'rows' => $rows,
            'totals' => ['debit' => $totalDebit, 'credit' => $totalCredit],
        ];
    }
}
