<?php

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FundCluster;
use App\Models\Payee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function bap_admin(): User
{
    return User::factory()->role('admin')->create();
}

function bap_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

function bap_glAccount(array $overrides = []): Account
{
    return Account::create(array_merge([
        'code' => '10102020',
        'title' => 'Cash in Bank-Local Currency, Current Account',
        'account_group' => 'asset',
        'normal_balance' => 'debit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ], $overrides));
}

function bap_bankAccount(array $overrides = []): BankAccount
{
    return BankAccount::create(array_merge([
        'name' => 'LBP Current Account',
        'bank_name' => 'Land Bank of the Philippines',
        'account_no' => '0000-1111-22',
        'fund_cluster_id' => bap_fundCluster()->id,
        'account_id' => bap_glAccount()->id,
        'is_active' => true,
    ], $overrides));
}

function bap_payee(array $overrides = []): Payee
{
    return Payee::create(array_merge([
        'name' => 'ACME Trading',
        'tin' => '123-456-789-000',
        'address' => 'Cotabato City',
        'type' => 'supplier',
        'is_active' => true,
    ], $overrides));
}

it('creates a bank account mapped to a postable asset GL account', function () {
    $admin = bap_admin();
    $fundCluster = bap_fundCluster();
    $glAccount = bap_glAccount();

    $this->actingAs($admin)
        ->post('/admin/bank-accounts', [
            'name' => 'LBP Current Account',
            'bank_name' => 'Land Bank of the Philippines',
            'account_no' => '0000-1111-22',
            'fund_cluster_id' => $fundCluster->id,
            'account_id' => $glAccount->id,
            'is_active' => true,
        ])
        ->assertRedirect('/admin/bank-accounts');

    $this->assertDatabaseHas('bank_accounts', [
        'name' => 'LBP Current Account',
        'fund_cluster_id' => $fundCluster->id,
        'account_id' => $glAccount->id,
    ]);
});

it('rejects a GL account that is not a postable active asset account', function (array $accountOverrides) {
    $admin = bap_admin();
    $fundCluster = bap_fundCluster();
    $glAccount = bap_glAccount($accountOverrides);

    $this->actingAs($admin)
        ->post('/admin/bank-accounts', [
            'name' => 'LBP Current Account',
            'bank_name' => 'Land Bank of the Philippines',
            'account_no' => '0000-1111-22',
            'fund_cluster_id' => $fundCluster->id,
            'account_id' => $glAccount->id,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('account_id');

    expect(BankAccount::count())->toBe(0);
})->with([
    'liability account' => [['code' => '20101010', 'account_group' => 'liability', 'normal_balance' => 'credit']],
    'non-postable account' => [['is_postable' => false]],
    'inactive account' => [['is_active' => false]],
]);

it('updates a bank account', function () {
    $admin = bap_admin();
    $bankAccount = bap_bankAccount();

    $this->actingAs($admin)
        ->put("/admin/bank-accounts/{$bankAccount->id}", [
            'name' => 'Renamed Account',
            'bank_name' => $bankAccount->bank_name,
            'account_no' => $bankAccount->account_no,
            'fund_cluster_id' => $bankAccount->fund_cluster_id,
            'account_id' => $bankAccount->account_id,
            'is_active' => false,
        ])
        ->assertRedirect('/admin/bank-accounts');

    $bankAccount->refresh();

    expect($bankAccount->name)->toBe('Renamed Account')
        ->and($bankAccount->is_active)->toBeFalse();
});

it('lists bank accounts with their fund cluster and GL account', function () {
    $admin = bap_admin();
    $bankAccount = bap_bankAccount();

    $this->actingAs($admin)
        ->get('/admin/bank-accounts')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/bank-accounts/Index')
            ->has('bankAccounts.data', 1)
            ->where('bankAccounts.data.0.name', $bankAccount->name)
            ->has('bankAccounts.data.0.fund_cluster')
            ->has('bankAccounts.data.0.account')
        );
});

it('creates a payee', function () {
    $admin = bap_admin();

    $this->actingAs($admin)
        ->post('/admin/payees', [
            'name' => 'ACME Trading',
            'tin' => '123-456-789-000',
            'address' => 'Cotabato City',
            'type' => 'supplier',
            'is_active' => true,
        ])
        ->assertRedirect('/admin/payees');

    $this->assertDatabaseHas('payees', [
        'name' => 'ACME Trading',
        'tin' => '123-456-789-000',
        'type' => 'supplier',
    ]);
});

it('rejects an invalid payee type', function () {
    $admin = bap_admin();

    $this->actingAs($admin)
        ->post('/admin/payees', [
            'name' => 'ACME Trading',
            'type' => 'contractor',
        ])
        ->assertSessionHasErrors('type');

    expect(Payee::count())->toBe(0);
});

it('updates a payee', function () {
    $admin = bap_admin();
    $payee = bap_payee();

    $this->actingAs($admin)
        ->put("/admin/payees/{$payee->id}", [
            'name' => 'Renamed Payee',
            'tin' => $payee->tin,
            'address' => $payee->address,
            'type' => 'other',
            'is_active' => false,
        ])
        ->assertRedirect('/admin/payees');

    $payee->refresh();

    expect($payee->name)->toBe('Renamed Payee')
        ->and($payee->type)->toBe('other')
        ->and($payee->is_active)->toBeFalse();
});

it('filters payees by type and search', function () {
    $admin = bap_admin();
    bap_payee(['name' => 'ACME Trading', 'type' => 'supplier']);
    bap_payee(['name' => 'Juan dela Cruz', 'type' => 'employee']);

    $this->actingAs($admin)
        ->get('/admin/payees?type=employee')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/payees/Index')
            ->has('payees.data', 1)
            ->where('payees.data.0.name', 'Juan dela Cruz')
        );

    $this->actingAs($admin)
        ->get('/admin/payees?search=ACME')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('payees.data', 1)
            ->where('payees.data.0.name', 'ACME Trading')
        );
});
