<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Illuminate\Testing\TestResponse;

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

function vexp_post(array $lines): TestResponse
{
    $fc = vexp_fundCluster();
    $cash = vexp_account('10101010');
    $income = vexp_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    [$line1, $line2] = $lines;

    return test()->actingAs(vexp_accountant())->post('/gl/jevs', [
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-04',
        'journal_type' => 'GJ',
        'particulars' => 'Verifier probe',
        'lines' => [
            ['account_id' => $cash->id, ...$line1],
            ['account_id' => $income->id, ...$line2],
        ],
    ]);
}

it('rejects scientific-notation amounts instead of storing them as 0.00', function () {
    $response = vexp_post([
        ['debit' => '1e3', 'credit' => null],
        ['debit' => null, 'credit' => '1000'],
    ]);

    $response->assertSessionHasErrors('lines.0.debit');
    expect(JournalEntryVoucher::count())->toBe(0);
});

it('rejects amounts with more than two decimal places instead of storing them as 0.00', function () {
    $response = vexp_post([
        ['debit' => '100.555', 'credit' => null],
        ['debit' => null, 'credit' => '100.56'],
    ]);

    $response->assertSessionHasErrors('lines.0.debit');
    expect(JournalEntryVoucher::count())->toBe(0);
});

it('still accepts plain two-decimal amounts', function () {
    $response = vexp_post([
        ['debit' => '1000.00', 'credit' => null],
        ['debit' => null, 'credit' => '1000'],
    ]);

    $response->assertSessionHasNoErrors();

    $jev = JournalEntryVoucher::query()->latest('id')->first();
    expect($jev)->not->toBeNull();
    $lines = $jev->lines()->orderBy('line_no')->get();
    expect((string) $lines[0]->debit)->toBe('1000.00');
    expect((string) $lines[1]->credit)->toBe('1000.00');
});
