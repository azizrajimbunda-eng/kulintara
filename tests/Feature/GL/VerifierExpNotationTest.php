<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;

function vexp_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '77', 'name' => 'Verifier Fund', 'is_active' => true]);
}

function vexp_accountant(): User
{
    return User::factory()->create(['role' => 'accountant']);
}

function vexp_account(string $code, array $overrides = []): Account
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

it('verifier: 1e3 debit passes validation and is stored as 0.00', function () {
    $fc = vexp_fundCluster();
    $cash = vexp_account('10101010');
    $income = vexp_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $response = $this->actingAs(vexp_accountant())->post('/gl/jevs', [
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-04',
        'journal_type' => 'GJ',
        'particulars' => 'Verifier probe',
        'lines' => [
            ['account_id' => $cash->id, 'debit' => '1e3', 'credit' => null],
            ['account_id' => $income->id, 'debit' => null, 'credit' => '1000'],
        ],
    ]);

    $response->assertSessionHasNoErrors();

    $jev = JournalEntryVoucher::query()->latest('id')->first();
    expect($jev)->not->toBeNull();
    $lines = $jev->lines()->orderBy('line_no')->get();
    dump([
        'status' => $response->status(),
        'line1' => ['debit' => (string) $lines[0]->debit, 'credit' => (string) $lines[0]->credit],
        'line2' => ['debit' => (string) $lines[1]->debit, 'credit' => (string) $lines[1]->credit],
    ]);
});

it('verifier: 100.555 also passes validation and is stored as 0.00', function () {
    $fc = vexp_fundCluster();
    $cash = vexp_account('10101010');
    $income = vexp_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $response = $this->actingAs(vexp_accountant())->post('/gl/jevs', [
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-04',
        'journal_type' => 'GJ',
        'particulars' => 'Verifier probe 2',
        'lines' => [
            ['account_id' => $cash->id, 'debit' => '100.555', 'credit' => null],
            ['account_id' => $income->id, 'debit' => null, 'credit' => '100.56'],
        ],
    ]);

    $response->assertSessionHasNoErrors();

    $jev = JournalEntryVoucher::query()->latest('id')->first();
    $lines = $jev->lines()->orderBy('line_no')->get();
    dump([
        'status' => $response->status(),
        'line1' => ['debit' => (string) $lines[0]->debit, 'credit' => (string) $lines[0]->credit],
        'line2' => ['debit' => (string) $lines[1]->debit, 'credit' => (string) $lines[1]->credit],
    ]);
});
