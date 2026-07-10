<?php

namespace App\Http\Controllers\GL;

use App\Http\Controllers\Controller;
use App\Http\Requests\GL\StoreJevRequest;
use App\Http\Requests\GL\UpdateJevRequest;
use App\Models\Account;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

class JevController extends Controller
{
    public function __construct(
        private readonly PostingService $posting,
        private readonly DocumentNumberService $documentNumbers,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['fund_cluster_id', 'status', 'journal_type', 'from', 'to', 'search']);

        $jevs = JournalEntryVoucher::query()
            ->with('fundCluster:id,code,name')
            ->when($filters['fund_cluster_id'] ?? null, fn ($query, $value) => $query->where('fund_cluster_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['journal_type'] ?? null, fn ($query, $value) => $query->where('journal_type', $value))
            ->when($filters['from'] ?? null, fn ($query, $value) => $query->whereDate('date', '>=', $value))
            ->when($filters['to'] ?? null, fn ($query, $value) => $query->whereDate('date', '<=', $value))
            ->when($filters['search'] ?? null, fn ($query, $value) => $query->where(
                fn ($query) => $query
                    ->where('jev_no', 'like', "%{$value}%")
                    ->orWhere('particulars', 'like', "%{$value}%")
            ))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('gl/jevs/Index', [
            'jevs' => $jevs,
            'fundClusters' => FundCluster::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('gl/jevs/Create', [
            'accounts' => $this->postableAccounts(),
            'fundClusters' => $this->activeFundClusters(),
        ]);
    }

    public function store(StoreJevRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $lines = $request->lines();

        $jev = DB::transaction(function () use ($request, $data, $lines): JournalEntryVoucher {
            $date = Carbon::parse($data['date']);

            $jev = JournalEntryVoucher::create([
                'jev_no' => $this->documentNumbers->next('jev', (int) $data['fund_cluster_id'], $date),
                'fund_cluster_id' => $data['fund_cluster_id'],
                'date' => $date->toDateString(),
                'particulars' => $data['particulars'],
                'journal_type' => $data['journal_type'],
                'status' => 'draft',
                'prepared_by' => $request->user()->id,
            ]);

            $this->createLines($jev, $lines);

            return $jev;
        });

        return redirect()
            ->route('gl.jevs.show', $jev)
            ->with('success', "JEV {$jev->jev_no} created as draft.");
    }

    public function show(JournalEntryVoucher $jev): Response
    {
        $jev->load([
            'lines.account:id,code,title',
            'fundCluster:id,code,name',
            'preparedBy:id,name',
            'postedBy:id,name',
            'reversalOf:id,jev_no',
            'reversal:id,jev_no,reversal_of_id',
        ]);

        [$totalDebit, $totalCredit] = $this->lineTotals($jev);

        return Inertia::render('gl/jevs/Show', [
            'jev' => [
                'id' => $jev->id,
                'jev_no' => $jev->jev_no,
                'date' => $jev->date->toDateString(),
                'journal_type' => $jev->journal_type,
                'particulars' => $jev->particulars,
                'status' => $jev->status,
                'fund_cluster' => $jev->fundCluster?->only(['id', 'code', 'name']),
                'prepared_by' => $jev->preparedBy?->name,
                'posted_by' => $jev->postedBy?->name,
                'posted_at' => $jev->posted_at?->format('Y-m-d H:i'),
                'reversal_of' => $jev->reversalOf?->only(['id', 'jev_no']),
                'reversal' => $jev->reversal?->only(['id', 'jev_no']),
                'lines' => $jev->lines->map(fn ($line) => [
                    'id' => $line->id,
                    'line_no' => $line->line_no,
                    'account_code' => $line->account?->code,
                    'account_title' => $line->account?->title,
                    'particulars' => $line->particulars,
                    'debit' => (string) $line->debit,
                    'credit' => (string) $line->credit,
                ])->values()->all(),
            ],
            'totals' => ['debit' => $totalDebit, 'credit' => $totalCredit],
        ]);
    }

    public function edit(JournalEntryVoucher $jev): Response
    {
        abort_unless($jev->status === 'draft', 403, 'Only draft JEVs can be edited.');
        $this->assertNotSystemGenerated($jev);

        $jev->load('lines');

        return Inertia::render('gl/jevs/Edit', [
            'jev' => [
                'id' => $jev->id,
                'jev_no' => $jev->jev_no,
                'fund_cluster_id' => $jev->fund_cluster_id,
                'date' => $jev->date->toDateString(),
                'journal_type' => $jev->journal_type,
                'particulars' => $jev->particulars,
                'lines' => $jev->lines->map(fn ($line) => [
                    'account_id' => $line->account_id,
                    'debit' => (string) $line->debit,
                    'credit' => (string) $line->credit,
                    'particulars' => $line->particulars,
                ])->values()->all(),
            ],
            'accounts' => $this->postableAccounts(),
            'fundClusters' => $this->activeFundClusters(),
        ]);
    }

    public function update(UpdateJevRequest $request, JournalEntryVoucher $jev): RedirectResponse
    {
        abort_unless($jev->status === 'draft', 403, 'Only draft JEVs can be updated.');
        $this->assertNotSystemGenerated($jev);

        $data = $request->validated();
        $lines = $request->lines();

        DB::transaction(function () use ($jev, $data, $lines): void {
            // The jev_no never changes, even when the fund cluster or date do.
            $jev->update([
                'fund_cluster_id' => $data['fund_cluster_id'],
                'date' => Carbon::parse($data['date'])->toDateString(),
                'particulars' => $data['particulars'],
                'journal_type' => $data['journal_type'],
            ]);

            $jev->lines()->delete();
            $this->createLines($jev, $lines);
        });

        return redirect()
            ->route('gl.jevs.show', $jev)
            ->with('success', "JEV {$jev->jev_no} updated.");
    }

    public function destroy(JournalEntryVoucher $jev): RedirectResponse
    {
        abort_unless($jev->status === 'draft', 403, 'Only draft JEVs can be deleted.');
        $this->assertNotSystemGenerated($jev);

        DB::transaction(function () use ($jev): void {
            $jev->lines()->delete();
            $jev->delete();
        });

        return redirect()
            ->route('gl.jevs.index')
            ->with('success', "JEV {$jev->jev_no} deleted.");
    }

    public function post(Request $request, JournalEntryVoucher $jev): RedirectResponse
    {
        try {
            $this->posting->post($jev, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['post' => $e->getMessage()]);
        }

        return redirect()
            ->route('gl.jevs.show', $jev)
            ->with('success', "JEV {$jev->jev_no} posted.");
    }

    public function reverse(Request $request, JournalEntryVoucher $jev): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $reversal = $this->posting->reverse($jev, $request->user(), $validated['reason']);
        } catch (\DomainException $e) {
            return back()->withErrors(['reverse' => $e->getMessage()]);
        }

        return redirect()
            ->route('gl.jevs.show', $reversal)
            ->with('success', "JEV {$jev->jev_no} reversed by {$reversal->jev_no}.");
    }

    public function print(JournalEntryVoucher $jev): View
    {
        $jev->load(['lines.account', 'fundCluster', 'preparedBy', 'postedBy']);

        [$totalDebit, $totalCredit] = $this->lineTotals($jev);

        return view('print.jev', [
            'jev' => $jev,
            'agency' => AgencyProfile::query()->first(),
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
        ]);
    }

    /**
     * JEVs drafted from a source document (DV payment, OR collection,
     * deposit) must stay in sync with that document — they may only be
     * posted or managed through the document's own workflow.
     */
    private function assertNotSystemGenerated(JournalEntryVoucher $jev): void
    {
        abort_if(
            $jev->reference_type !== null,
            403,
            'This JEV was generated from a source document and can only be managed through that document.'
        );
    }

    /**
     * @param  list<array{account_id: int, debit: string, credit: string, particulars: string|null}>  $lines
     */
    private function createLines(JournalEntryVoucher $jev, array $lines): void
    {
        foreach ($lines as $index => $line) {
            $jev->lines()->create([
                'account_id' => $line['account_id'],
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'particulars' => $line['particulars'],
                'line_no' => $index + 1,
            ]);
        }
    }

    /**
     * @return array{0: string, 1: string} [total debit, total credit] as scale-2 strings.
     */
    private function lineTotals(JournalEntryVoucher $jev): array
    {
        $totalDebit = '0.00';
        $totalCredit = '0.00';

        foreach ($jev->lines as $line) {
            $totalDebit = bcadd($totalDebit, (string) $line->debit, 2);
            $totalCredit = bcadd($totalCredit, (string) $line->credit, 2);
        }

        return [$totalDebit, $totalCredit];
    }

    private function postableAccounts()
    {
        return Account::query()
            ->where('is_active', true)
            ->where('is_postable', true)
            ->orderBy('code')
            ->get(['id', 'code', 'title']);
    }

    private function activeFundClusters()
    {
        return FundCluster::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }
}
