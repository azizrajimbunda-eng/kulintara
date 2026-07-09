<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function tbr_fundCluster(string $code = '01', string $name = 'Regular Agency Fund'): FundCluster
{
    return FundCluster::create(['code' => $code, 'name' => $name, 'is_active' => true]);
}

function tbr_account(string $code, array $overrides = []): Account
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

/**
 * @param  list<array{account_id: int, debit?: string, credit?: string}>  $lines
 */
function tbr_jev(FundCluster $fundCluster, User $user, array $lines, string $date, string $status = 'posted'): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('%s-2026-07-6%03d', $fundCluster->code, $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => $date,
        'particulars' => 'Trial balance test entry',
        'journal_type' => 'GJ',
        'status' => $status,
        'prepared_by' => $user->id,
        'posted_by' => $status === 'posted' ? $user->id : null,
        'posted_at' => $status === 'posted' ? now() : null,
    ]);

    foreach (array_values($lines) as $index => $line) {
        $jev->lines()->create([
            'account_id' => $line['account_id'],
            'debit' => $line['debit'] ?? '0.00',
            'credit' => $line['credit'] ?? '0.00',
            'line_no' => $index + 1,
        ]);
    }

    return $jev;
}

it('redirects guests to the login page', function () {
    $this->get('/reports/trial-balance')->assertRedirect('/login');
});

it('renders for a viewer even when no fund clusters exist', function () {
    $this->actingAs(User::factory()->create())
        ->get('/reports/trial-balance')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/TrialBalance')
            ->where('filters.fund_cluster_id', null)
            ->has('rows', 0)
            ->where('totals.debit', '0.00')
            ->where('totals.credit', '0.00')
        );
});

it('aggregates posted balances per account with balanced totals', function () {
    $viewer = User::factory()->create();
    $fundCluster = tbr_fundCluster();
    $otherCluster = tbr_fundCluster('05', 'Internally Generated Funds');

    $cash = tbr_account('10101010');
    $income = tbr_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    $expense = tbr_account('50201010', ['account_group' => 'expense', 'normal_balance' => 'debit']);

    // Posted activity in July 2026.
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ], '2026-07-10');
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $expense->id, 'debit' => '400.00'],
        ['account_id' => $cash->id, 'credit' => '400.00'],
    ], '2026-07-15');

    // Excluded: draft, later month, other fund cluster.
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '999.00'],
        ['account_id' => $income->id, 'credit' => '999.00'],
    ], '2026-07-20', 'draft');
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '250.00'],
        ['account_id' => $income->id, 'credit' => '250.00'],
    ], '2026-08-05');
    tbr_jev($otherCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '77.00'],
        ['account_id' => $income->id, 'credit' => '77.00'],
    ], '2026-07-12');

    $this->actingAs($viewer)
        ->get("/reports/trial-balance?fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/TrialBalance')
            ->where('filters.fund_cluster_id', $fundCluster->id)
            ->where('filters.year', 2026)
            ->where('filters.month', 7)
            ->has('rows', 3)
            ->where('rows.0.code', '10101010')
            ->where('rows.0.debit', '1100.00')
            ->where('rows.0.credit', '0.00')
            ->where('rows.1.code', '40202010')
            ->where('rows.1.debit', '0.00')
            ->where('rows.1.credit', '1500.00')
            ->where('rows.2.code', '50201010')
            ->where('rows.2.debit', '400.00')
            ->where('rows.2.credit', '0.00')
            ->where('totals.debit', '1500.00')
            ->where('totals.credit', '1500.00')
        );
});

it('includes activity from earlier months as of the selected month', function () {
    $viewer = User::factory()->create();
    $fundCluster = tbr_fundCluster();

    $cash = tbr_account('10101010');
    $income = tbr_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1000.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ], '2026-06-15');
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '500.00'],
        ['account_id' => $income->id, 'credit' => '500.00'],
    ], '2026-07-31');

    $this->actingAs($viewer)
        ->get("/reports/trial-balance?fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.code', '10101010')
            ->where('rows.0.debit', '1500.00')
            ->where('totals.debit', '1500.00')
            ->where('totals.credit', '1500.00')
        );
});

it('hides accounts whose balance nets to zero', function () {
    $viewer = User::factory()->create();
    $fundCluster = tbr_fundCluster();

    $cash = tbr_account('10101010');
    $advances = tbr_account('19901040');

    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $advances->id, 'debit' => '300.00'],
        ['account_id' => $cash->id, 'credit' => '300.00'],
    ], '2026-07-05');
    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '300.00'],
        ['account_id' => $advances->id, 'credit' => '300.00'],
    ], '2026-07-20');

    $this->actingAs($viewer)
        ->get("/reports/trial-balance?fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('rows', 0));
});

it('renders the print view with the report data', function () {
    $viewer = User::factory()->create();
    $fundCluster = tbr_fundCluster();

    $cash = tbr_account('10101010');
    $income = tbr_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    tbr_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1100.00'],
        ['account_id' => $income->id, 'credit' => '1100.00'],
    ], '2026-07-10');

    $this->actingAs($viewer)
        ->get("/reports/trial-balance/print?fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertSee('TRIAL BALANCE')
        ->assertSee('As of July 31, 2026')
        ->assertSee('10101010')
        ->assertSee('1,100.00');
});
