<?php

namespace App\Http\Controllers\Disbursements;

use App\Http\Controllers\Controller;
use App\Http\Requests\Disbursements\PayDvRequest;
use App\Http\Requests\Disbursements\StoreDvRequest;
use App\Http\Requests\Disbursements\UpdateDvRequest;
use App\Models\Account;
use App\Models\AgencyProfile;
use App\Models\BankAccount;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\ObligationRequest;
use App\Models\Payee;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DvController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'fund_cluster_id' => $request->query('fund_cluster_id'),
            'status' => $request->query('status'),
            'mode_of_payment' => $request->query('mode_of_payment'),
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'search' => $request->query('search'),
        ];

        $dvs = DisbursementVoucher::query()
            ->with(['fundCluster', 'payee'])
            ->when($filters['fund_cluster_id'], fn ($query, $value) => $query->where('fund_cluster_id', $value))
            ->when($filters['status'], fn ($query, $value) => $query->where('status', $value))
            ->when($filters['mode_of_payment'], fn ($query, $value) => $query->where('mode_of_payment', $value))
            ->when($filters['date_from'], fn ($query, $value) => $query->whereDate('date', '>=', $value))
            ->when($filters['date_to'], fn ($query, $value) => $query->whereDate('date', '<=', $value))
            ->when($filters['search'], function ($query, $value) {
                $query->where(function ($query) use ($value) {
                    $query->where('dv_no', 'like', "%{$value}%")
                        ->orWhere('particulars', 'like', "%{$value}%")
                        ->orWhereHas('payee', fn ($query) => $query->where('name', 'like', "%{$value}%"));
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('disbursements/dvs/Index', [
            'dvs' => $dvs,
            'fundClusters' => FundCluster::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('disbursements/dvs/Create', $this->formOptions());
    }

    public function store(StoreDvRequest $request, DocumentNumberService $documentNumbers): RedirectResponse
    {
        $data = $request->validated();
        [$gross, $totalDeductions, $net] = $this->totals($data);

        $dv = DB::transaction(function () use ($data, $documentNumbers, $gross, $totalDeductions, $net) {
            $dv = DisbursementVoucher::create([
                'dv_no' => $documentNumbers->next('dv', (int) $data['fund_cluster_id'], Carbon::parse($data['date'])),
                'fund_cluster_id' => $data['fund_cluster_id'],
                'date' => $data['date'],
                'payee_id' => $data['payee_id'],
                'obligation_request_id' => $data['obligation_request_id'] ?? null,
                'particulars' => $data['particulars'],
                'mode_of_payment' => $data['mode_of_payment'],
                'gross_amount' => $gross,
                'total_deductions' => $totalDeductions,
                'net_amount' => $net,
                'status' => 'draft',
            ]);

            $this->writeLines($dv, $data);

            return $dv;
        });

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} created.");
    }

    public function show(DisbursementVoucher $dv): Response
    {
        $dv->load([
            'fundCluster',
            'payee',
            'obligationRequest',
            'lines.account',
            'deductions.account',
            'certifiedBy',
            'approvedBy',
            'bankAccount.account',
            'journalEntryVoucher',
        ]);

        return Inertia::render('disbursements/dvs/Show', [
            'dv' => $dv,
            'bankAccounts' => BankAccount::query()
                ->where('fund_cluster_id', $dv->fund_cluster_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'bank_name', 'account_no']),
        ]);
    }

    public function edit(DisbursementVoucher $dv): Response
    {
        abort_unless($dv->status === 'draft', 403);

        $dv->load(['lines', 'deductions']);

        return Inertia::render('disbursements/dvs/Edit', ['dv' => $dv] + $this->formOptions());
    }

    public function update(UpdateDvRequest $request, DisbursementVoucher $dv): RedirectResponse
    {
        abort_unless($dv->status === 'draft', 403);

        $data = $request->validated();
        [$gross, $totalDeductions, $net] = $this->totals($data);

        DB::transaction(function () use ($dv, $data, $gross, $totalDeductions, $net): void {
            $dv->update([
                'date' => $data['date'],
                'payee_id' => $data['payee_id'],
                'obligation_request_id' => $data['obligation_request_id'] ?? null,
                'particulars' => $data['particulars'],
                'mode_of_payment' => $data['mode_of_payment'],
                'gross_amount' => $gross,
                'total_deductions' => $totalDeductions,
                'net_amount' => $net,
            ]);

            $dv->lines()->delete();
            $dv->deductions()->delete();

            $this->writeLines($dv, $data);
        });

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} updated.");
    }

    public function destroy(DisbursementVoucher $dv): RedirectResponse
    {
        abort_unless($dv->status === 'draft', 403);

        DB::transaction(fn () => $dv->delete());

        return redirect()
            ->route('disbursements.dvs.index')
            ->with('success', "Disbursement voucher {$dv->dv_no} deleted.");
    }

    /**
     * draft → for_approval. The accountant certifies cash is available.
     */
    public function submit(Request $request, DisbursementVoucher $dv): RedirectResponse
    {
        abort_unless($dv->status === 'draft', 403);

        $dv->update([
            'status' => 'for_approval',
            'certified_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} submitted for approval.");
    }

    /**
     * for_approval → approved.
     */
    public function approve(Request $request, DisbursementVoucher $dv): RedirectResponse
    {
        abort_unless($dv->status === 'for_approval', 403);

        $dv->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} approved for payment.");
    }

    /**
     * approved → paid. Records payment details and drafts the payment JEV.
     */
    public function pay(PayDvRequest $request, DisbursementVoucher $dv, PostingService $postingService): RedirectResponse
    {
        abort_unless($dv->status === 'approved', 403);

        $data = $request->validated();

        try {
            DB::transaction(function () use ($dv, $data, $request, $postingService): void {
                // Re-read under lock: the pre-transaction status check can
                // race a concurrent pay/cancel and double-draft the JEV.
                $locked = DisbursementVoucher::query()->whereKey($dv->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'approved') {
                    throw new \DomainException("Only approved disbursement vouchers can be paid. DV {$locked->dv_no} is {$locked->status}.");
                }

                $locked->update([
                    'payment_date' => $data['payment_date'],
                    'payment_reference' => $data['payment_reference'],
                    'bank_account_id' => $locked->mode_of_payment === 'cash' ? null : $data['bank_account_id'],
                    'status' => 'paid',
                ]);

                // draftFromDisbursement links the JEV to the DV itself.
                $postingService->draftFromDisbursement($locked, $request->user());
            });
        } catch (\DomainException $e) {
            return back()
                ->with('error', $e->getMessage())
                ->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} paid. JEV drafted for accountant review.");
    }

    /**
     * Any status except paid → cancelled.
     */
    public function cancel(DisbursementVoucher $dv): RedirectResponse
    {
        abort_unless($dv->status !== 'paid', 403);

        try {
            DB::transaction(function () use ($dv): void {
                $locked = DisbursementVoucher::query()->whereKey($dv->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'paid') {
                    throw new \DomainException("DV {$locked->dv_no} was already paid and can no longer be cancelled.");
                }

                $locked->update(['status' => 'cancelled']);
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()
            ->route('disbursements.dvs.show', $dv)
            ->with('success', "Disbursement voucher {$dv->dv_no} cancelled.");
    }

    public function print(DisbursementVoucher $dv): \Illuminate\Contracts\View\View
    {
        $dv->load([
            'fundCluster',
            'payee',
            'obligationRequest',
            'lines.account',
            'deductions.account',
            'certifiedBy',
            'approvedBy',
            'bankAccount',
            'journalEntryVoucher',
        ]);

        return view('print.dv', [
            'dv' => $dv,
            'agency' => AgencyProfile::first(),
        ]);
    }

    /**
     * Reference data shared by the create and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'fundClusters' => FundCluster::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'payees' => Payee::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'tin']),
            'accounts' => Account::query()
                ->where('is_postable', true)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'title']),
            'obligationRequests' => ObligationRequest::query()
                ->where('status', 'obligated')
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get(['id', 'ors_no', 'fund_cluster_id', 'payee_id', 'particulars', 'total_amount']),
        ];
    }

    /**
     * Compute gross, total deductions and net from validated input (bcmath).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: string}
     */
    private function totals(array $data): array
    {
        $gross = '0.00';

        foreach ($data['lines'] as $line) {
            $gross = bcadd($gross, (string) $line['amount'], 2);
        }

        $totalDeductions = '0.00';

        foreach ($data['deductions'] ?? [] as $deduction) {
            $totalDeductions = bcadd($totalDeductions, (string) $deduction['amount'], 2);
        }

        return [$gross, $totalDeductions, bcsub($gross, $totalDeductions, 2)];
    }

    /**
     * Persist charge lines and deduction rows for the DV.
     *
     * @param  array<string, mixed>  $data
     */
    private function writeLines(DisbursementVoucher $dv, array $data): void
    {
        foreach (array_values($data['lines']) as $index => $line) {
            $dv->lines()->create([
                'account_id' => $line['account_id'],
                'amount' => bcadd((string) $line['amount'], '0', 2),
                'line_no' => $index + 1,
            ]);
        }

        foreach (array_values($data['deductions'] ?? []) as $index => $deduction) {
            $dv->deductions()->create([
                'account_id' => $deduction['account_id'],
                'description' => $deduction['description'],
                'amount' => bcadd((string) $deduction['amount'], '0', 2),
                'line_no' => $index + 1,
            ]);
        }
    }
}
