<?php

namespace App\Http\Controllers\Collections;

use App\Http\Controllers\Controller;
use App\Http\Requests\Collections\StoreDepositRequest;
use App\Models\AgencyProfile;
use App\Models\BankAccount;
use App\Models\Deposit;
use App\Models\OfficialReceipt;
use App\Services\DocumentNumberService;
use App\Services\PostingService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DepositController extends Controller
{
    public function __construct(
        private readonly PostingService $postingService,
        private readonly DocumentNumberService $documentNumbers,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'date_from', 'date_to', 'search']);

        $deposits = Deposit::query()
            ->with(['bankAccount.fundCluster', 'preparedBy'])
            ->withCount('officialReceipts')
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['date_from'] ?? null, fn ($query, $value) => $query->whereDate('date', '>=', $value))
            ->when($filters['date_to'] ?? null, fn ($query, $value) => $query->whereDate('date', '<=', $value))
            ->when($filters['search'] ?? null, function ($query, $value) {
                $query->where(function ($query) use ($value) {
                    $query->whereLike('deposit_no', "%{$value}%")
                        ->orWhereLike('reference', "%{$value}%");
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('collections/deposits/Index', [
            'deposits' => $deposits,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('collections/deposits/Create', [
            'bankAccounts' => BankAccount::query()
                ->where('is_active', true)
                ->with('fundCluster:id,code,name')
                ->orderBy('name')
                ->get(['id', 'name', 'bank_name', 'account_no', 'fund_cluster_id']),
            'availableReceipts' => OfficialReceipt::query()
                ->where('status', 'issued')
                ->whereNull('deposit_id')
                ->orderBy('date')
                ->orderBy('or_no')
                ->get(['id', 'or_no', 'date', 'payer_name', 'total_amount', 'fund_cluster_id']),
        ]);
    }

    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $deposit = DB::transaction(function () use ($validated, $request): Deposit {
            $bankAccount = BankAccount::query()->findOrFail($validated['bank_account_id']);

            $receipts = OfficialReceipt::query()
                ->whereIn('id', $validated['official_receipt_ids'])
                ->lockForUpdate()
                ->get();

            foreach ($receipts as $receipt) {
                if ($receipt->status !== 'issued' || $receipt->deposit_id !== null) {
                    throw ValidationException::withMessages([
                        'official_receipt_ids' => "OR {$receipt->or_no} is not an issued, undeposited receipt.",
                    ]);
                }

                if ($receipt->fund_cluster_id !== $bankAccount->fund_cluster_id) {
                    throw ValidationException::withMessages([
                        'official_receipt_ids' => "OR {$receipt->or_no} does not belong to the bank account's fund cluster.",
                    ]);
                }
            }

            $total = '0.00';

            foreach ($receipts as $receipt) {
                $total = bcadd($total, (string) $receipt->total_amount, 2);
            }

            $deposit = Deposit::create([
                'deposit_no' => $this->documentNumbers->next('dep', $bankAccount->fund_cluster_id, Carbon::parse($validated['date'])),
                'date' => $validated['date'],
                'bank_account_id' => $bankAccount->id,
                'reference' => $validated['reference'] ?? null,
                'total_amount' => $total,
                'status' => 'draft',
                'prepared_by' => $request->user()->id,
            ]);

            OfficialReceipt::query()
                ->whereIn('id', $receipts->pluck('id'))
                ->update(['deposit_id' => $deposit->id]);

            return $deposit;
        });

        return redirect()
            ->route('collections.deposits.show', $deposit)
            ->with('success', "Deposit {$deposit->deposit_no} created.");
    }

    public function show(Deposit $deposit): Response
    {
        $deposit->load([
            'bankAccount.fundCluster',
            'bankAccount.account',
            'preparedBy',
            'journalEntryVoucher',
            'officialReceipts' => fn ($query) => $query->orderBy('date')->orderBy('or_no'),
        ]);

        return Inertia::render('collections/deposits/Show', [
            'deposit' => $deposit,
        ]);
    }

    public function finalize(Request $request, Deposit $deposit): RedirectResponse
    {
        abort_unless($deposit->status === 'draft', 422, 'Only draft deposits can be finalized.');

        try {
            DB::transaction(function () use ($request, $deposit): void {
                // Re-read under lock: the pre-transaction status check can
                // race a concurrent finalize and double-draft the JEV.
                $locked = Deposit::query()->whereKey($deposit->id)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'draft') {
                    throw new \DomainException("Only draft deposits can be finalized. Deposit {$locked->deposit_no} is {$locked->status}.");
                }

                $this->postingService->draftFromDeposit($locked, $request->user());

                $locked->forceFill(['status' => 'deposited'])->save();
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['finalize' => $e->getMessage()]);
        }

        return redirect()
            ->route('collections.deposits.show', $deposit)
            ->with('success', "Deposit {$deposit->deposit_no} finalized.");
    }

    public function destroy(Deposit $deposit): RedirectResponse
    {
        abort_unless($deposit->status === 'draft', 422, 'Only draft deposits can be deleted.');

        DB::transaction(function () use ($deposit): void {
            $deposit->officialReceipts()->update(['deposit_id' => null]);
            $deposit->delete();
        });

        return redirect()
            ->route('collections.deposits.index')
            ->with('success', "Deposit {$deposit->deposit_no} deleted.");
    }

    public function print(Deposit $deposit): View
    {
        $deposit->load([
            'bankAccount.fundCluster',
            'preparedBy',
            'officialReceipts' => fn ($query) => $query->orderBy('date')->orderBy('or_no'),
        ]);

        return view('print.deposit', [
            'deposit' => $deposit,
            'agency' => AgencyProfile::first(),
        ]);
    }
}
