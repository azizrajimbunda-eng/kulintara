<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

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
    $fundCluster = report_fundCluster();
    $otherCluster = report_fundCluster('05', 'Internally Generated Funds');

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    $expense = report_account('50201010', ['account_group' => 'expense', 'normal_balance' => 'debit']);

    // Posted activity in July 2026.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ], '2026-07-10');
    report_jev($fundCluster, $viewer, [
        ['account_id' => $expense->id, 'debit' => '400.00'],
        ['account_id' => $cash->id, 'credit' => '400.00'],
    ], '2026-07-15');

    // Excluded: draft, later month, other fund cluster.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '999.00'],
        ['account_id' => $income->id, 'credit' => '999.00'],
    ], '2026-07-20', 'GJ', 'draft');
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '250.00'],
        ['account_id' => $income->id, 'credit' => '250.00'],
    ], '2026-08-05');
    report_jev($otherCluster, $viewer, [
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
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $advances = report_account('19901040');

    report_jev($fundCluster, $viewer, [
        ['account_id' => $advances->id, 'debit' => '300.00'],
        ['account_id' => $cash->id, 'credit' => '300.00'],
    ], '2026-07-05');
    report_jev($fundCluster, $viewer, [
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
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    report_jev($fundCluster, $viewer, [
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
