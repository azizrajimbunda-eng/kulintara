<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * Account group derived from the first digit of the RCA code.
     *
     * @var array<string, string>
     */
    private const GROUP_BY_FIRST_DIGIT = [
        '1' => 'asset',
        '2' => 'liability',
        '3' => 'equity',
        '4' => 'income',
        '5' => 'expense',
    ];

    /**
     * Chart of accounts browser.
     */
    public function index(Request $request): Response
    {
        $filters = [
            'search' => (string) $request->query('search', ''),
            'account_group' => (string) $request->query('account_group', ''),
            'is_active' => (string) $request->query('is_active', ''),
        ];

        $accounts = Account::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where(function ($query) use ($filters) {
                    $query->where('code', 'like', "%{$filters['search']}%")
                        ->orWhere('title', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['account_group'] !== '', fn ($query) => $query->where('account_group', $filters['account_group']))
            ->when($filters['is_active'] !== '', fn ($query) => $query->where('is_active', $filters['is_active'] === '1'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/accounts/Index', [
            'accounts' => $accounts,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/accounts/Create');
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['account_group'] = self::GROUP_BY_FIRST_DIGIT[$data['code'][0]];

        $account = Account::create($data);

        return redirect()
            ->route('admin.accounts.index')
            ->with('success', "Account {$account->code} created.");
    }

    public function edit(Account $account): Response
    {
        return Inertia::render('admin/accounts/Edit', [
            'account' => $account->only([
                'id',
                'code',
                'title',
                'account_group',
                'normal_balance',
                'is_contra',
                'is_postable',
                'is_active',
                'description',
            ]),
            'hasJournalLines' => $account->journalEntryLines()->exists(),
        ]);
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        $data = $request->validated();

        if ($data['code'] !== $account->code && $account->journalEntryLines()->exists()) {
            throw ValidationException::withMessages([
                'code' => 'The account code cannot be changed because journal lines already reference this account.',
            ]);
        }

        $data['account_group'] = self::GROUP_BY_FIRST_DIGIT[$data['code'][0]];

        $account->update($data);

        return redirect()
            ->route('admin.accounts.index')
            ->with('success', "Account {$account->code} updated.");
    }
}
