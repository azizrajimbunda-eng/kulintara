<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBankAccountRequest;
use App\Http\Requests\Admin\UpdateBankAccountRequest;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FundCluster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => (string) $request->query('search', ''),
            'is_active' => (string) $request->query('is_active', ''),
        ];

        $bankAccounts = BankAccount::query()
            ->with(['fundCluster:id,code,name', 'account:id,code,title'])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where(function ($query) use ($filters) {
                    $query->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('bank_name', 'like', "%{$filters['search']}%")
                        ->orWhere('account_no', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['is_active'] !== '', fn ($query) => $query->where('is_active', $filters['is_active'] === '1'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/bank-accounts/Index', [
            'bankAccounts' => $bankAccounts,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/bank-accounts/Create', $this->formOptions());
    }

    public function store(StoreBankAccountRequest $request): RedirectResponse
    {
        $bankAccount = BankAccount::create($request->validated());

        return redirect()
            ->route('admin.bank-accounts.index')
            ->with('success', "Bank account {$bankAccount->name} created.");
    }

    public function edit(BankAccount $bankAccount): Response
    {
        return Inertia::render('admin/bank-accounts/Edit', [
            'bankAccount' => $bankAccount->only([
                'id',
                'name',
                'bank_name',
                'account_no',
                'fund_cluster_id',
                'account_id',
                'is_active',
            ]),
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateBankAccountRequest $request, BankAccount $bankAccount): RedirectResponse
    {
        $bankAccount->update($request->validated());

        return redirect()
            ->route('admin.bank-accounts.index')
            ->with('success', "Bank account {$bankAccount->name} updated.");
    }

    /**
     * @return array{fundClusters: \Illuminate\Support\Collection, glAccounts: \Illuminate\Support\Collection}
     */
    private function formOptions(): array
    {
        return [
            'fundClusters' => FundCluster::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'glAccounts' => Account::query()
                ->where('account_group', 'asset')
                ->where('is_postable', true)
                ->where('is_active', true)
                ->orderBy('code')
                ->get(['id', 'code', 'title']),
        ];
    }
}
