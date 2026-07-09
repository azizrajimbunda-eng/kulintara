<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function acct_admin(): User
{
    return User::factory()->role('admin')->create();
}

function acct_make(string $code, array $overrides = []): Account
{
    return Account::create(array_merge([
        'code' => $code,
        'title' => "Account {$code}",
        'account_group' => 'asset',
        'normal_balance' => 'debit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ], $overrides));
}

function acct_withJournalLine(Account $account, User $user): void
{
    $fundCluster = FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);

    $jev = JournalEntryVoucher::create([
        'jev_no' => '01-2026-07-9901',
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'particulars' => 'Test journal entry',
        'journal_type' => 'GJ',
        'status' => 'draft',
        'prepared_by' => $user->id,
    ]);

    $jev->lines()->create([
        'account_id' => $account->id,
        'debit' => '100.00',
        'credit' => '0.00',
        'line_no' => 1,
    ]);
}

it('derives the account group from the first digit of the code', function (string $code, string $group, string $balance) {
    $admin = acct_admin();

    $this->actingAs($admin)
        ->post('/admin/accounts', [
            'code' => $code,
            'title' => "Account {$code}",
            'normal_balance' => $balance,
            'is_contra' => false,
            'is_postable' => true,
            'is_active' => true,
            'description' => null,
        ])
        ->assertRedirect('/admin/accounts');

    $this->assertDatabaseHas('accounts', [
        'code' => $code,
        'account_group' => $group,
    ]);
})->with([
    ['10101010', 'asset', 'debit'],
    ['20201010', 'liability', 'credit'],
    ['30101010', 'equity', 'credit'],
    ['40202010', 'income', 'credit'],
    ['50201010', 'expense', 'debit'],
]);

it('rejects a duplicate account code', function () {
    $admin = acct_admin();
    acct_make('10101010');

    $this->actingAs($admin)
        ->from('/admin/accounts/create')
        ->post('/admin/accounts', [
            'code' => '10101010',
            'title' => 'Duplicate Cash',
            'normal_balance' => 'debit',
        ])
        ->assertRedirect('/admin/accounts/create')
        ->assertSessionHasErrors('code');

    expect(Account::where('code', '10101010')->count())->toBe(1);
});

it('rejects codes that are not 8 digits starting with 1-5', function (string $code) {
    $admin = acct_admin();

    $this->actingAs($admin)
        ->post('/admin/accounts', [
            'code' => $code,
            'title' => 'Bad Code',
            'normal_balance' => 'debit',
        ])
        ->assertSessionHasErrors('code');
})->with(['9', '61010101', '1010101', '101010100', 'abcdefgh']);

it('blocks changing the code of an account that has journal lines', function () {
    $admin = acct_admin();
    $account = acct_make('10101010');
    acct_withJournalLine($account, $admin);

    $this->actingAs($admin)
        ->put("/admin/accounts/{$account->id}", [
            'code' => '10102020',
            'title' => $account->title,
            'normal_balance' => 'debit',
        ])
        ->assertSessionHasErrors('code');

    expect($account->refresh()->code)->toBe('10101010');
});

it('still allows editing other fields of an account with journal lines', function () {
    $admin = acct_admin();
    $account = acct_make('10101010', ['is_active' => true]);
    acct_withJournalLine($account, $admin);

    $this->actingAs($admin)
        ->put("/admin/accounts/{$account->id}", [
            'code' => '10101010',
            'title' => 'Cash-Collecting Officers (renamed)',
            'normal_balance' => 'debit',
            'is_active' => false,
        ])
        ->assertRedirect('/admin/accounts');

    $account->refresh();

    expect($account->title)->toBe('Cash-Collecting Officers (renamed)')
        ->and($account->is_active)->toBeFalse();
});

it('re-derives the account group when the code changes on an unused account', function () {
    $admin = acct_admin();
    $account = acct_make('10101010');

    $this->actingAs($admin)
        ->put("/admin/accounts/{$account->id}", [
            'code' => '40202010',
            'title' => $account->title,
            'normal_balance' => 'credit',
        ])
        ->assertRedirect('/admin/accounts');

    $account->refresh();

    expect($account->code)->toBe('40202010')
        ->and($account->account_group)->toBe('income');
});

it('filters the chart of accounts browser', function () {
    $admin = acct_admin();
    acct_make('10101010', ['title' => 'Cash-Collecting Officers']);
    acct_make('20101010', ['title' => 'Due to BIR', 'account_group' => 'liability', 'normal_balance' => 'credit']);
    acct_make('10309010', ['title' => 'Old Asset', 'is_active' => false]);

    $this->actingAs($admin)
        ->get('/admin/accounts?search=BIR')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/accounts/Index')
            ->has('accounts.data', 1)
            ->where('accounts.data.0.code', '20101010')
        );

    $this->actingAs($admin)
        ->get('/admin/accounts?account_group=asset&is_active=1')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('accounts.data', 1)
            ->where('accounts.data.0.code', '10101010')
        );
});
