<?php

namespace App\Http\Controllers\Collections;

use App\Http\Controllers\Controller;
use App\Http\Requests\Collections\StoreOfficialReceiptRequest;
use App\Models\Account;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Models\OfficialReceipt;
use App\Services\PostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OfficialReceiptController extends Controller
{
    public function __construct(
        private readonly PostingService $postingService,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['fund_cluster_id', 'status', 'deposited', 'date_from', 'date_to', 'search']);

        $receipts = OfficialReceipt::query()
            ->with(['fundCluster', 'collectingOfficer', 'deposit'])
            ->when($filters['fund_cluster_id'] ?? null, fn ($query, $value) => $query->where('fund_cluster_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['deposited'] ?? null, function ($query, $value) {
                if ($value === 'deposited') {
                    $query->whereNotNull('deposit_id');
                } elseif ($value === 'undeposited') {
                    $query->whereNull('deposit_id');
                }
            })
            ->when($filters['date_from'] ?? null, fn ($query, $value) => $query->whereDate('date', '>=', $value))
            ->when($filters['date_to'] ?? null, fn ($query, $value) => $query->whereDate('date', '<=', $value))
            ->when($filters['search'] ?? null, function ($query, $value) {
                $query->where(function ($query) use ($value) {
                    $query->where('or_no', 'like', "%{$value}%")
                        ->orWhere('payer_name', 'like', "%{$value}%");
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('collections/receipts/Index', [
            'receipts' => $receipts,
            'fundClusters' => FundCluster::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('collections/receipts/Create', [
            'fundClusters' => FundCluster::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'accounts' => Account::query()
                ->whereIn('account_group', ['income', 'liability'])
                ->where('is_postable', true)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'title']),
        ]);
    }

    public function store(StoreOfficialReceiptRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $or = DB::transaction(function () use ($validated, $request): OfficialReceipt {
            $total = '0.00';

            foreach ($validated['lines'] as $line) {
                $total = bcadd($total, (string) $line['amount'], 2);
            }

            $or = OfficialReceipt::create([
                'or_no' => $validated['or_no'],
                'fund_cluster_id' => $validated['fund_cluster_id'],
                'date' => $validated['date'],
                'payer_name' => $validated['payer_name'],
                'payer_address' => $validated['payer_address'] ?? null,
                'mode' => $validated['mode'],
                'check_details' => $validated['mode'] === 'check' ? ($validated['check_details'] ?? null) : null,
                'total_amount' => $total,
                'status' => 'issued',
                'collecting_officer_id' => $request->user()->id,
            ]);

            foreach (array_values($validated['lines']) as $index => $line) {
                $or->lines()->create([
                    'account_id' => $line['account_id'],
                    'amount' => (string) $line['amount'],
                    'line_no' => $index + 1,
                ]);
            }

            $this->postingService->draftFromCollection($or, $request->user());

            return $or;
        });

        return redirect()
            ->route('collections.ors.show', $or)
            ->with('success', "Official Receipt {$or->or_no} issued.");
    }

    public function show(OfficialReceipt $or): Response
    {
        $or->load([
            'fundCluster',
            'collectingOfficer',
            'deposit',
            'journalEntryVoucher',
            'lines.account',
        ]);

        return Inertia::render('collections/receipts/Show', [
            'receipt' => $or,
        ]);
    }

    public function cancel(Request $request, OfficialReceipt $or): RedirectResponse
    {
        abort_unless($or->status === 'issued', 422, 'Only issued official receipts can be cancelled.');
        abort_unless($or->deposit_id === null, 422, 'Deposited official receipts cannot be cancelled.');

        try {
            DB::transaction(function () use ($request, $or): void {
                $jev = $or->journalEntryVoucher;

                if ($jev !== null && $jev->status === 'draft') {
                    $or->forceFill(['journal_entry_voucher_id' => null])->save();
                    $jev->delete();
                } elseif ($jev !== null && $jev->status === 'posted') {
                    $this->postingService->reverse($jev, $request->user(), "OR {$or->or_no} cancelled");
                }

                $or->forceFill(['status' => 'cancelled'])->save();
            });
        } catch (\DomainException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return redirect()
            ->route('collections.ors.show', $or)
            ->with('success', "Official Receipt {$or->or_no} cancelled.");
    }

    public function print(OfficialReceipt $or): \Illuminate\Contracts\View\View
    {
        $or->load(['fundCluster', 'collectingOfficer', 'lines.account']);

        return view('print.or', [
            'or' => $or,
            'agency' => AgencyProfile::first(),
        ]);
    }
}
