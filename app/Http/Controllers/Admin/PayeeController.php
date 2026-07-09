<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePayeeRequest;
use App\Http\Requests\Admin\UpdatePayeeRequest;
use App\Models\Payee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayeeController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => (string) $request->query('search', ''),
            'type' => (string) $request->query('type', ''),
            'is_active' => (string) $request->query('is_active', ''),
        ];

        $payees = Payee::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where(function ($query) use ($filters) {
                    $query->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('tin', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['type'] !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['is_active'] !== '', fn ($query) => $query->where('is_active', $filters['is_active'] === '1'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/payees/Index', [
            'payees' => $payees,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/payees/Create');
    }

    public function store(StorePayeeRequest $request): RedirectResponse
    {
        $payee = Payee::create($request->validated());

        return redirect()
            ->route('admin.payees.index')
            ->with('success', "Payee {$payee->name} created.");
    }

    public function edit(Payee $payee): Response
    {
        return Inertia::render('admin/payees/Edit', [
            'payee' => $payee->only(['id', 'name', 'tin', 'address', 'type', 'is_active']),
        ]);
    }

    public function update(UpdatePayeeRequest $request, Payee $payee): RedirectResponse
    {
        $payee->update($request->validated());

        return redirect()
            ->route('admin.payees.index')
            ->with('success', "Payee {$payee->name} updated.");
    }
}
