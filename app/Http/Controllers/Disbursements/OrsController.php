<?php

namespace App\Http\Controllers\Disbursements;

use App\Http\Controllers\Controller;
use App\Http\Requests\Disbursements\StoreOrsRequest;
use App\Http\Requests\Disbursements\UpdateOrsRequest;
use App\Models\Account;
use App\Models\AgencyProfile;
use App\Models\FundCluster;
use App\Models\ObligationRequest;
use App\Models\Payee;
use App\Services\DocumentNumberService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrsController extends Controller
{
    /**
     * List obligation requests with filters and pagination.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'fund_cluster_id' => $request->query('fund_cluster_id', ''),
            'status' => $request->query('status', ''),
            'date_from' => $request->query('date_from', ''),
            'date_to' => $request->query('date_to', ''),
            'search' => $request->query('search', ''),
        ];

        $orsList = ObligationRequest::query()
            ->with(['payee:id,name', 'fundCluster:id,code,name'])
            ->when($filters['fund_cluster_id'], fn ($query, $value) => $query->where('fund_cluster_id', $value))
            ->when($filters['status'], fn ($query, $value) => $query->where('status', $value))
            ->when($filters['date_from'], fn ($query, $value) => $query->whereDate('date', '>=', $value))
            ->when($filters['date_to'], fn ($query, $value) => $query->whereDate('date', '<=', $value))
            ->when($filters['search'], function ($query, $value) {
                $query->where(function ($inner) use ($value) {
                    $inner->where('ors_no', 'like', "%{$value}%")
                        ->orWhere('particulars', 'like', "%{$value}%")
                        ->orWhereHas('payee', fn ($payee) => $payee->where('name', 'like', "%{$value}%"));
                });
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('disbursements/ors/Index', [
            'orsList' => $orsList,
            'fundClusters' => FundCluster::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => $filters,
            'flash' => ['success' => session('success')],
        ]);
    }

    /**
     * Show the form for creating a new obligation request.
     */
    public function create(): Response
    {
        return Inertia::render('disbursements/ors/Create', [
            'fundClusters' => FundCluster::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'payees' => Payee::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'address']),
            'accounts' => Account::query()
                ->where('is_active', true)
                ->where('is_postable', true)
                ->orderBy('code')
                ->get(['id', 'code', 'title']),
        ]);
    }

    /**
     * Store a new draft obligation request.
     */
    public function store(StoreOrsRequest $request, DocumentNumberService $documentNumbers): RedirectResponse
    {
        $validated = $request->validated();

        $ors = DB::transaction(function () use ($validated, $request, $documentNumbers) {
            $totalAmount = '0.00';

            foreach ($validated['lines'] as $line) {
                $totalAmount = bcadd($totalAmount, (string) $line['amount'], 2);
            }

            $ors = ObligationRequest::create([
                'ors_no' => $documentNumbers->next('ors', (int) $validated['fund_cluster_id'], Carbon::parse($validated['date'])),
                'fund_cluster_id' => $validated['fund_cluster_id'],
                'date' => $validated['date'],
                'payee_id' => $validated['payee_id'],
                'office' => $validated['office'] ?? null,
                'address' => $validated['address'] ?? null,
                'particulars' => $validated['particulars'],
                'status' => 'draft',
                'total_amount' => $totalAmount,
                'requested_by' => $request->user()->id,
            ]);

            foreach (array_values($validated['lines']) as $index => $line) {
                $ors->lines()->create([
                    'account_id' => $line['account_id'],
                    'amount' => (string) $line['amount'],
                    'line_no' => $index + 1,
                ]);
            }

            return $ors;
        });

        return redirect()
            ->route('disbursements.ors.show', $ors)
            ->with('success', "Obligation Request {$ors->ors_no} created as draft.");
    }

    /**
     * Display an obligation request.
     */
    public function show(ObligationRequest $ors): Response
    {
        $ors->load(['lines.account:id,code,title', 'payee:id,name', 'fundCluster:id,code,name', 'requestedBy:id,name']);

        return Inertia::render('disbursements/ors/Show', [
            'ors' => $ors,
            'flash' => ['success' => session('success')],
        ]);
    }

    /**
     * Show the form for editing a draft obligation request.
     */
    public function edit(ObligationRequest $ors): Response
    {
        abort_unless($ors->status === 'draft', 403, 'Only draft obligation requests can be edited.');

        $ors->load('lines');

        return Inertia::render('disbursements/ors/Edit', [
            'ors' => $ors,
            'fundClusters' => FundCluster::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
            'payees' => Payee::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'address']),
            'accounts' => Account::query()
                ->where('is_active', true)
                ->where('is_postable', true)
                ->orderBy('code')
                ->get(['id', 'code', 'title']),
        ]);
    }

    /**
     * Update a draft obligation request, replacing its lines.
     */
    public function update(UpdateOrsRequest $request, ObligationRequest $ors): RedirectResponse
    {
        abort_unless($ors->status === 'draft', 403, 'Only draft obligation requests can be edited.');

        $validated = $request->validated();

        DB::transaction(function () use ($ors, $validated) {
            $totalAmount = '0.00';

            foreach ($validated['lines'] as $line) {
                $totalAmount = bcadd($totalAmount, (string) $line['amount'], 2);
            }

            // fund_cluster_id never changes; ors_no encodes the cluster.
            $ors->update([
                'date' => $validated['date'],
                'payee_id' => $validated['payee_id'],
                'office' => $validated['office'] ?? null,
                'address' => $validated['address'] ?? null,
                'particulars' => $validated['particulars'],
                'total_amount' => $totalAmount,
            ]);

            $ors->lines()->delete();

            foreach (array_values($validated['lines']) as $index => $line) {
                $ors->lines()->create([
                    'account_id' => $line['account_id'],
                    'amount' => (string) $line['amount'],
                    'line_no' => $index + 1,
                ]);
            }
        });

        return redirect()
            ->route('disbursements.ors.show', $ors)
            ->with('success', "Obligation Request {$ors->ors_no} updated.");
    }

    /**
     * Delete a draft obligation request.
     */
    public function destroy(ObligationRequest $ors): RedirectResponse
    {
        abort_unless($ors->status === 'draft', 403, 'Only draft obligation requests can be deleted.');

        DB::transaction(function () use ($ors) {
            $ors->lines()->delete();
            $ors->delete();
        });

        return redirect()
            ->route('disbursements.ors.index')
            ->with('success', "Obligation Request {$ors->ors_no} deleted.");
    }

    /**
     * Obligate a draft ORS (budget officer certifies allotment available).
     */
    public function obligate(ObligationRequest $ors): RedirectResponse
    {
        abort_unless($ors->status === 'draft', 403, 'Only draft obligation requests can be obligated.');

        $ors->update(['status' => 'obligated']);

        return redirect()
            ->route('disbursements.ors.show', $ors)
            ->with('success', "Obligation Request {$ors->ors_no} obligated.");
    }

    /**
     * Cancel a draft or obligated ORS.
     */
    public function cancel(ObligationRequest $ors): RedirectResponse
    {
        abort_unless(in_array($ors->status, ['draft', 'obligated'], true), 403, 'Only draft or obligated obligation requests can be cancelled.');

        if ($ors->disbursementVouchers()->where('status', '!=', 'cancelled')->exists()) {
            return back()->withErrors([
                'cancel' => "Obligation Request {$ors->ors_no} has disbursement vouchers charged against it. Cancel those first.",
            ]);
        }

        $ors->update(['status' => 'cancelled']);

        return redirect()
            ->route('disbursements.ors.show', $ors)
            ->with('success', "Obligation Request {$ors->ors_no} cancelled.");
    }

    /**
     * Render the printable GAM-style ORS.
     */
    public function print(ObligationRequest $ors): View
    {
        $ors->load(['lines.account:id,code,title', 'payee:id,name', 'fundCluster:id,code,name', 'requestedBy:id,name']);

        return view('print.ors', [
            'ors' => $ors,
            'agency' => AgencyProfile::first(),
        ]);
    }
}
