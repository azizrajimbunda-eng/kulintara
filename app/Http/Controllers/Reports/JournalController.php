<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Support\Csv;
use Carbon\Carbon;
use Generator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const JOURNAL_TYPES = [
        'GJ' => 'General Journal',
        'CRJ' => 'Cash Receipts Journal',
        'CDJ' => 'Cash Disbursements Journal',
        'CkDJ' => 'Check Disbursements Journal',
    ];

    public function index(Request $request): Response
    {
        [$fundClusters, $fundCluster, $journalType, $year, $month] = $this->resolveFilters($request);
        $report = $this->buildReport($fundCluster?->id, $journalType, $year, $month);

        return Inertia::render('reports/Journals', [
            'journalTypes' => self::JOURNAL_TYPES,
            'fundClusters' => $fundClusters,
            'filters' => [
                'journal_type' => $journalType,
                'fund_cluster_id' => $fundCluster?->id,
                'year' => $year,
                'month' => $month,
            ],
            'jevs' => $report['jevs'],
            'totals' => $report['totals'],
        ]);
    }

    public function print(Request $request): View
    {
        [, $fundCluster, $journalType, $year, $month] = $this->resolveFilters($request);
        $report = $this->buildReport($fundCluster?->id, $journalType, $year, $month);

        return view('print.journals', [
            'agency' => AgencyProfile::first(),
            'fundCluster' => $fundCluster,
            'journalType' => $journalType,
            'journalTitle' => self::JOURNAL_TYPES[$journalType],
            'period' => Carbon::create($year, $month, 1),
            'jevs' => $report['jevs'],
            'totals' => $report['totals'],
        ]);
    }

    /**
     * The same journal as a CSV download, one row per journal entry line so
     * the result is a flat table a spreadsheet can pivot and total.
     *
     * The leading Row Type column distinguishes posting lines from the totals
     * line, so filtering to "detail" before summing gives the real figure
     * rather than double it.
     */
    public function csv(Request $request): StreamedResponse
    {
        [, $fundCluster, $journalType, $year, $month] = $this->resolveFilters($request);

        // With no active fund cluster buildReport returns zeros, and a CSV of
        // those reads as a real journal rather than an absence of context.
        // Matches the general-ledger export.
        if ($fundCluster === null) {
            abort(404, 'Select an active fund cluster before exporting the journal.');
        }

        $report = $this->buildReport($fundCluster->id, $journalType, $year, $month);

        return Csv::download(
            sprintf(
                '%s-%s-%04d-%02d.csv',
                strtolower($journalType),
                $fundCluster->code,
                $year,
                $month,
            ),
            [
                'Row Type',
                'Date',
                'JEV No.',
                'JEV Particulars',
                'Account Code',
                'Account Title',
                'Line Particulars',
                'Debit',
                'Credit',
            ],
            self::reportRows($report),
        );
    }

    /**
     * Yield the export a row at a time rather than building a third full copy
     * of the month beside the models and the nested array buildReport holds.
     *
     * @param  array{jevs: list<array<string, mixed>>, totals: array{debit: string, credit: string}}  $report
     * @return Generator<int, list<string|null>>
     */
    private static function reportRows(array $report): Generator
    {
        foreach ($report['jevs'] as $jev) {
            foreach ($jev['lines'] as $line) {
                yield [
                    'detail',
                    $jev['date'],
                    $jev['jev_no'],
                    $jev['particulars'],
                    $line['account_code'],
                    $line['account_title'],
                    $line['particulars'],
                    $line['debit'],
                    $line['credit'],
                ];
            }
        }

        yield ['total', '', '', '', '', '', 'TOTAL', $report['totals']['debit'], $report['totals']['credit']];
    }

    /**
     * Resolve fund clusters plus the validated journal type / month filters.
     *
     * @return array{0: Collection<int, FundCluster>, 1: FundCluster|null, 2: string, 3: int, 4: int}
     */
    private function resolveFilters(Request $request): array
    {
        $fundClusters = FundCluster::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $fundCluster = $fundClusters->firstWhere('id', (int) $request->input('fund_cluster_id'))
            ?? $fundClusters->first();

        $journalType = $request->input('journal_type', 'GJ');

        if (! array_key_exists($journalType, self::JOURNAL_TYPES)) {
            $journalType = 'GJ';
        }

        $year = (int) ($request->input('year') ?: now()->year);
        $year = max(2000, min(2100, $year));

        $month = (int) ($request->input('month') ?: now()->month);
        $month = max(1, min(12, $month));

        return [$fundClusters, $fundCluster, $journalType, $year, $month];
    }

    /**
     * Posted JEVs of the given type for the month, chronological, with lines
     * and per-JEV plus grand totals.
     *
     * @return array{
     *     jevs: list<array{
     *         id: int,
     *         jev_no: string,
     *         date: string,
     *         particulars: string,
     *         lines: list<array{account_code: string, account_title: string, particulars: string|null, debit: string, credit: string}>,
     *         total_debit: string,
     *         total_credit: string
     *     }>,
     *     totals: array{debit: string, credit: string}
     * }
     */
    private function buildReport(?int $fundClusterId, string $journalType, int $year, int $month): array
    {
        if ($fundClusterId === null) {
            return ['jevs' => [], 'totals' => ['debit' => '0.00', 'credit' => '0.00']];
        }

        $start = Carbon::create($year, $month, 1);

        $jevs = JournalEntryVoucher::query()
            ->with(['lines.account:id,code,title'])
            ->where('status', 'posted')
            ->where('fund_cluster_id', $fundClusterId)
            ->where('journal_type', $journalType)
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $start->copy()->endOfMonth()->toDateString())
            ->orderBy('date')
            ->orderBy('jev_no')
            ->get();

        $entries = [];
        $grandDebit = '0.00';
        $grandCredit = '0.00';

        foreach ($jevs as $jev) {
            $jevDebit = '0.00';
            $jevCredit = '0.00';
            $lines = [];

            foreach ($jev->lines as $line) {
                $debit = (string) $line->debit;
                $credit = (string) $line->credit;

                $jevDebit = bcadd($jevDebit, $debit, 2);
                $jevCredit = bcadd($jevCredit, $credit, 2);

                $lines[] = [
                    'account_code' => $line->account->code,
                    'account_title' => $line->account->title,
                    'particulars' => $line->particulars,
                    'debit' => $debit,
                    'credit' => $credit,
                ];
            }

            $entries[] = [
                'id' => $jev->id,
                'jev_no' => $jev->jev_no,
                'date' => $jev->date->toDateString(),
                'particulars' => $jev->particulars,
                'lines' => $lines,
                'total_debit' => $jevDebit,
                'total_credit' => $jevCredit,
            ];

            $grandDebit = bcadd($grandDebit, $jevDebit, 2);
            $grandCredit = bcadd($grandCredit, $jevCredit, 2);
        }

        return [
            'jevs' => $entries,
            'totals' => ['debit' => $grandDebit, 'credit' => $grandCredit],
        ];
    }
}
