<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Support\Csv;
use App\Support\Decimal;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LedgerController extends Controller
{
    public function index(Request $request): Response
    {
        [$accounts, $account, $fundClusters, $fundCluster, $dateFrom, $dateTo] = $this->resolveFilters($request);
        $ledger = $this->buildLedger($account, $fundCluster?->id, $dateFrom, $dateTo);

        return Inertia::render('reports/GeneralLedger', [
            'accounts' => $accounts,
            'fundClusters' => $fundClusters,
            'filters' => [
                'account_id' => $account?->id,
                'fund_cluster_id' => $fundCluster?->id,
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
            ],
            'account' => $account === null ? null : [
                'id' => $account->id,
                'code' => $account->code,
                'title' => $account->title,
                'normal_balance' => $account->normal_balance,
            ],
            'ledger' => $ledger,
        ]);
    }

    public function print(Request $request): View
    {
        [, $account, , $fundCluster, $dateFrom, $dateTo] = $this->resolveFilters($request);
        $ledger = $this->buildLedger($account, $fundCluster?->id, $dateFrom, $dateTo);

        return view('print.general-ledger', [
            'agency' => AgencyProfile::first(),
            'account' => $account,
            'fundCluster' => $fundCluster,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'ledger' => $ledger,
        ]);
    }

    /**
     * The same ledger as a CSV download, so figures can be reconciled in a
     * spreadsheet and the data moved elsewhere without this software.
     *
     * The leading Row Type column distinguishes posting lines from the
     * balance and totals lines. Without it a SUM or pivot over the amount
     * columns silently counts those lines as postings.
     */
    public function csv(Request $request): StreamedResponse
    {
        [, $account, , $fundCluster, $dateFrom, $dateTo] = $this->resolveFilters($request);

        // resolveFilters defaults the fund cluster but deliberately does not
        // default the account. Exporting without one would hand back a
        // well-formed ledger of zeros that reads as a statement of no
        // activity, which is worse than an error.
        if ($account === null) {
            abort(404, 'Select an account before exporting the general ledger.');
        }

        $ledger = $this->buildLedger($account, $fundCluster?->id, $dateFrom, $dateTo);

        $rows = [['beginning', '', '', 'Beginning balance', '', '', $ledger['beginning_balance']]];

        foreach ($ledger['entries'] as $entry) {
            $rows[] = [
                'detail',
                $entry['date'],
                $entry['jev_no'],
                $entry['particulars'],
                $entry['debit'],
                $entry['credit'],
                $entry['balance'],
            ];
        }

        $rows[] = ['total', '', '', 'TOTAL', $ledger['totals']['debit'], $ledger['totals']['credit'], ''];
        $rows[] = ['ending', '', '', 'Ending balance', '', '', $ledger['ending_balance']];

        return Csv::download(
            sprintf(
                'general-ledger-%s-%s-to-%s.csv',
                $account->code,
                $dateFrom->toDateString(),
                $dateTo->toDateString(),
            ),
            ['Row Type', 'Date', 'JEV No.', 'Particulars', 'Debit', 'Credit', 'Balance'],
            $rows,
        );
    }

    /**
     * Resolve the account/fund-cluster pickers and the validated date range.
     *
     * @return array{
     *     0: Collection<int, Account>,
     *     1: Account|null,
     *     2: Collection<int, FundCluster>,
     *     3: FundCluster|null,
     *     4: Carbon,
     *     5: Carbon
     * }
     */
    private function resolveFilters(Request $request): array
    {
        $accounts = Account::query()
            ->orderBy('code')
            ->get(['id', 'code', 'title', 'normal_balance']);

        $account = $accounts->firstWhere('id', (int) $request->input('account_id'));

        $fundClusters = FundCluster::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);

        $fundCluster = $fundClusters->firstWhere('id', (int) $request->input('fund_cluster_id'))
            ?? $fundClusters->first();

        $dateFrom = $this->parseDate($request->input('date_from')) ?? now()->startOfMonth();
        $dateTo = $this->parseDate($request->input('date_to')) ?? now()->endOfMonth();

        if ($dateFrom->gt($dateTo)) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return [$accounts, $account, $fundClusters, $fundCluster, $dateFrom, $dateTo];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Posted lines of the account within the range, chronological, with a
     * beginning-balance row and a running balance that honors the account's
     * normal balance.
     *
     * @return array{
     *     beginning_balance: string,
     *     entries: list<array{date: string, jev_no: string, particulars: string|null, debit: string, credit: string, balance: string}>,
     *     totals: array{debit: string, credit: string},
     *     ending_balance: string
     * }
     */
    private function buildLedger(?Account $account, ?int $fundClusterId, Carbon $dateFrom, Carbon $dateTo): array
    {
        if ($account === null || $fundClusterId === null) {
            return [
                'beginning_balance' => '0.00',
                'entries' => [],
                'totals' => ['debit' => '0.00', 'credit' => '0.00'],
                'ending_balance' => '0.00',
            ];
        }

        $base = DB::table('journal_entry_lines')
            ->join('journal_entry_vouchers', 'journal_entry_vouchers.id', '=', 'journal_entry_lines.journal_entry_voucher_id')
            ->where('journal_entry_vouchers.status', 'posted')
            ->where('journal_entry_vouchers.fund_cluster_id', $fundClusterId)
            ->where('journal_entry_lines.account_id', $account->id);

        $opening = (clone $base)
            ->whereDate('journal_entry_vouchers.date', '<', $dateFrom->toDateString())
            ->selectRaw('COALESCE(SUM(journal_entry_lines.debit), 0) as total_debit, COALESCE(SUM(journal_entry_lines.credit), 0) as total_credit')
            ->first();

        $openingDebit = Decimal::fromAggregate($opening->total_debit);
        $openingCredit = Decimal::fromAggregate($opening->total_credit);

        $beginning = $account->normal_balance === 'credit'
            ? bcsub($openingCredit, $openingDebit, 2)
            : bcsub($openingDebit, $openingCredit, 2);

        $lines = (clone $base)
            ->whereDate('journal_entry_vouchers.date', '>=', $dateFrom->toDateString())
            ->whereDate('journal_entry_vouchers.date', '<=', $dateTo->toDateString())
            ->orderBy('journal_entry_vouchers.date')
            ->orderBy('journal_entry_vouchers.jev_no')
            ->orderBy('journal_entry_lines.line_no')
            ->get([
                'journal_entry_vouchers.date as jev_date',
                'journal_entry_vouchers.jev_no',
                'journal_entry_vouchers.particulars as jev_particulars',
                'journal_entry_lines.particulars as line_particulars',
                'journal_entry_lines.debit',
                'journal_entry_lines.credit',
            ]);

        $entries = [];
        $running = $beginning;
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($lines as $line) {
            $debit = Decimal::fromAggregate($line->debit);
            $credit = Decimal::fromAggregate($line->credit);

            $movement = $account->normal_balance === 'credit'
                ? bcsub($credit, $debit, 2)
                : bcsub($debit, $credit, 2);

            $running = bcadd($running, $movement, 2);
            $totalDebit = bcadd($totalDebit, $debit, 2);
            $totalCredit = bcadd($totalCredit, $credit, 2);

            $entries[] = [
                'date' => substr((string) $line->jev_date, 0, 10),
                'jev_no' => $line->jev_no,
                'particulars' => $line->line_particulars ?: $line->jev_particulars,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $running,
            ];
        }

        return [
            'beginning_balance' => $beginning,
            'entries' => $entries,
            'totals' => ['debit' => $totalDebit, 'credit' => $totalCredit],
            'ending_balance' => $running,
        ];
    }
}
