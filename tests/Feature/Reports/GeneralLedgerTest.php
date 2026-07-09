<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function led_fundCluster(string $code = '01', string $name = 'Regular Agency Fund'): FundCluster
{
    return FundCluster::create(['code' => $code, 'name' => $name, 'is_active' => true]);
}

function led_account(string $code, array $overrides = []): Account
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
function led_jev(FundCluster $fundCluster, User $user, array $lines, string $date, string $status = 'posted'): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('%s-2026-07-4%03d', $fundCluster->code, $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => $date,
        'particulars' => "Ledger test entry {$counter}",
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
    $this->get('/reports/general-ledger')->assertRedirect('/login');
});

it('renders for a viewer with no account selected and no data', function () {
    $this->actingAs(User::factory()->create())
        ->get('/reports/general-ledger')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/GeneralLedger')
            ->where('account', null)
            ->where('filters.account_id', null)
            ->has('ledger.entries', 0)
            ->where('ledger.beginning_balance', '0.00')
            ->where('ledger.ending_balance', '0.00')
        );
});

it('computes a running balance with a beginning balance for a debit-normal account', function () {
    $viewer = User::factory()->create();
    $fundCluster = led_fundCluster();
    $otherCluster = led_fundCluster('05', 'Internally Generated Funds');

    $cash = led_account('10101010');
    $income = led_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    $expense = led_account('50201010', ['account_group' => 'expense', 'normal_balance' => 'debit']);

    // Before the range: builds the beginning balance.
    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1000.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ], '2026-06-15');

    // In range.
    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '500.00'],
        ['account_id' => $income->id, 'credit' => '500.00'],
    ], '2026-07-05');
    led_jev($fundCluster, $viewer, [
        ['account_id' => $expense->id, 'debit' => '200.00'],
        ['account_id' => $cash->id, 'credit' => '200.00'],
    ], '2026-07-12');

    // Excluded: draft, other fund cluster, after range.
    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '999.00'],
        ['account_id' => $income->id, 'credit' => '999.00'],
    ], '2026-07-20', 'draft');
    led_jev($otherCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '77.00'],
        ['account_id' => $income->id, 'credit' => '77.00'],
    ], '2026-07-08');
    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '50.00'],
        ['account_id' => $income->id, 'credit' => '50.00'],
    ], '2026-08-02');

    $this->actingAs($viewer)
        ->get("/reports/general-ledger?account_id={$cash->id}&fund_cluster_id={$fundCluster->id}&date_from=2026-07-01&date_to=2026-07-31")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/GeneralLedger')
            ->where('account.code', '10101010')
            ->where('account.normal_balance', 'debit')
            ->where('ledger.beginning_balance', '1000.00')
            ->has('ledger.entries', 2)
            ->where('ledger.entries.0.date', '2026-07-05')
            ->where('ledger.entries.0.debit', '500.00')
            ->where('ledger.entries.0.balance', '1500.00')
            ->where('ledger.entries.1.date', '2026-07-12')
            ->where('ledger.entries.1.credit', '200.00')
            ->where('ledger.entries.1.balance', '1300.00')
            ->where('ledger.totals.debit', '500.00')
            ->where('ledger.totals.credit', '200.00')
            ->where('ledger.ending_balance', '1300.00')
        );
});

it('honors a credit-normal account when computing the running balance', function () {
    $viewer = User::factory()->create();
    $fundCluster = led_fundCluster();

    $cash = led_account('10101010');
    $income = led_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '750.00'],
        ['account_id' => $income->id, 'credit' => '750.00'],
    ], '2026-07-03');
    led_jev($fundCluster, $viewer, [
        ['account_id' => $income->id, 'debit' => '100.00'],
        ['account_id' => $cash->id, 'credit' => '100.00'],
    ], '2026-07-10');

    $this->actingAs($viewer)
        ->get("/reports/general-ledger?account_id={$income->id}&fund_cluster_id={$fundCluster->id}&date_from=2026-07-01&date_to=2026-07-31")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ledger.beginning_balance', '0.00')
            ->where('ledger.entries.0.balance', '750.00')
            ->where('ledger.entries.1.balance', '650.00')
            ->where('ledger.ending_balance', '650.00')
        );
});

it('renders the print view with the ledger data', function () {
    $viewer = User::factory()->create();
    $fundCluster = led_fundCluster();

    $cash = led_account('10101010');
    $income = led_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1000.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ], '2026-06-15');
    led_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '500.00'],
        ['account_id' => $income->id, 'credit' => '500.00'],
    ], '2026-07-05');

    $this->actingAs($viewer)
        ->get("/reports/general-ledger/print?account_id={$cash->id}&fund_cluster_id={$fundCluster->id}&date_from=2026-07-01&date_to=2026-07-31")
        ->assertOk()
        ->assertSee('GENERAL LEDGER')
        ->assertSee('10101010')
        ->assertSee('Beginning balance')
        ->assertSee('1,000.00')
        ->assertSee('1,500.00');
});
