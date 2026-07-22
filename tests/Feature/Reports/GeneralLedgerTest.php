<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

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
    $fundCluster = report_fundCluster();
    $otherCluster = report_fundCluster('05', 'Internally Generated Funds');

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    $expense = report_account('50201010', ['account_group' => 'expense', 'normal_balance' => 'debit']);

    // Before the range: builds the beginning balance.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1000.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ], '2026-06-15');

    // In range.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '500.00'],
        ['account_id' => $income->id, 'credit' => '500.00'],
    ], '2026-07-05');
    report_jev($fundCluster, $viewer, [
        ['account_id' => $expense->id, 'debit' => '200.00'],
        ['account_id' => $cash->id, 'credit' => '200.00'],
    ], '2026-07-12');

    // Excluded: draft, other fund cluster, after range.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '999.00'],
        ['account_id' => $income->id, 'credit' => '999.00'],
    ], '2026-07-20', 'GJ', 'draft');
    report_jev($otherCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '77.00'],
        ['account_id' => $income->id, 'credit' => '77.00'],
    ], '2026-07-08');
    report_jev($fundCluster, $viewer, [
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
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '750.00'],
        ['account_id' => $income->id, 'credit' => '750.00'],
    ], '2026-07-03');
    report_jev($fundCluster, $viewer, [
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
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1000.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ], '2026-06-15');
    report_jev($fundCluster, $viewer, [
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

it('clamps an unbounded date range to the maximum span', function () {
    $viewer = User::factory()->create();
    $fundCluster = report_fundCluster();
    $cash = report_account('10101010');

    // date_from and date_to come straight from the query string, so a hand
    // edited URL can ask for every posting ever made. The resolved dates are
    // echoed back to the page, so the clamp is visible rather than silent.
    $this->actingAs($viewer)
        ->get("/reports/general-ledger?account_id={$cash->id}&fund_cluster_id={$fundCluster->id}&date_from=2000-01-01&date_to=2100-12-31")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.date_to', '2100-12-31')
            // Exactly MAX_RANGE_DAYS (366) back from date_to.
            ->where('filters.date_from', '2099-12-30')
        );
});

it('leaves a range within the maximum span untouched', function () {
    $viewer = User::factory()->create();
    $fundCluster = report_fundCluster();
    $cash = report_account('10101010');

    $this->actingAs($viewer)
        ->get("/reports/general-ledger?account_id={$cash->id}&fund_cluster_id={$fundCluster->id}&date_from=2026-01-01&date_to=2026-06-30")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.date_from', '2026-01-01')
            ->where('filters.date_to', '2026-06-30')
        );
});
