<?php

use App\Models\Account;
use App\Models\Deposit;
use App\Models\FundCluster;
use App\Models\OfficialReceipt;
use App\Models\BankAccount;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{fundCluster: FundCluster, income: Account, cashier: User}
 */
function colrcd_setup(): array
{
    $fundCluster = FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);

    $income = Account::create([
        'code' => '40202010',
        'title' => 'Rent/Lease Income',
        'account_group' => 'income',
        'normal_balance' => 'credit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ]);

    $cashier = User::factory()->create(['role' => 'cashier']);

    return compact('fundCluster', 'income', 'cashier');
}

function colrcd_receipt(FundCluster $fundCluster, User $officer, Account $account, string $amount, array $overrides = []): OfficialReceipt
{
    static $counter = 0;
    $counter++;

    $or = OfficialReceipt::create(array_merge([
        'or_no' => sprintf('OR-7%04d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'total_amount' => $amount,
        'status' => 'issued',
        'collecting_officer_id' => $officer->id,
    ], $overrides));

    $or->lines()->create([
        'account_id' => $account->id,
        'amount' => $amount,
        'line_no' => 1,
    ]);

    return $or;
}

it('renders the rcd page with collection and deposit totals', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colrcd_setup();

    $bankGl = Account::create([
        'code' => '10102020',
        'title' => 'Cash in Bank - Local Currency, Current Account',
        'account_group' => 'asset',
        'normal_balance' => 'debit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ]);

    $bankAccount = BankAccount::create([
        'name' => 'LBP Current Account',
        'bank_name' => 'Land Bank of the Philippines',
        'account_no' => '0001-2345-67',
        'fund_cluster_id' => $fundCluster->id,
        'account_id' => $bankGl->id,
        'is_active' => true,
    ]);

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9001',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '1000.00',
        'status' => 'deposited',
        'prepared_by' => $cashier->id,
    ]);

    colrcd_receipt($fundCluster, $cashier, $income, '1000.00', ['deposit_id' => $deposit->id]);
    colrcd_receipt($fundCluster, $cashier, $income, '250.50');
    colrcd_receipt($fundCluster, $cashier, $income, '99.99', ['status' => 'cancelled']);

    $this->actingAs($cashier)
        ->get('/collections/rcd')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collections/Rcd')
            ->has('rows', 3)
            ->where('rows.0.nature', 'Rent/Lease Income')
            ->where('rows.0.deposit_no', 'DEP-2026-07-9001')
            ->where('totals.collections', '1250.50')
            ->where('totals.deposited', '1000.00')
            ->where('totals.undeposited', '250.50')
        );
});

it('filters the rcd by date range and fund cluster', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colrcd_setup();

    $otherCluster = FundCluster::create(['code' => '05', 'name' => 'Internally Generated Funds', 'is_active' => true]);

    colrcd_receipt($fundCluster, $cashier, $income, '400.00');
    colrcd_receipt($otherCluster, $cashier, $income, '111.00');
    colrcd_receipt($fundCluster, $cashier, $income, '55.00', ['date' => now()->subMonths(2)->toDateString()]);

    $this->actingAs($cashier)
        ->get('/collections/rcd?fund_cluster_id='.$fundCluster->id
            .'&date_from='.now()->startOfMonth()->toDateString()
            .'&date_to='.now()->endOfMonth()->toDateString())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('collections/Rcd')
            ->has('rows', 1)
            ->where('totals.collections', '400.00')
            ->where('totals.undeposited', '400.00')
        );
});

it('renders the rcd print view', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colrcd_setup();

    colrcd_receipt($fundCluster, $cashier, $income, '400.00');

    $this->actingAs($cashier)
        ->get('/collections/rcd/print')
        ->assertOk()
        ->assertSee('REPORT OF COLLECTIONS AND DEPOSITS')
        ->assertSee('Collecting Officer');
});
