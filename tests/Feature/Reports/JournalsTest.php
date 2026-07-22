<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests to the login page', function () {
    $this->get('/reports/journals')->assertRedirect('/login');
});

it('renders with defaults for a viewer even when no fund clusters exist', function () {
    $this->actingAs(User::factory()->create())
        ->get('/reports/journals')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Journals')
            ->where('filters.journal_type', 'GJ')
            ->where('filters.fund_cluster_id', null)
            ->has('jevs', 0)
            ->where('totals.debit', '0.00')
            ->where('totals.credit', '0.00')
        );
});

it('lists posted jevs of the selected type and month chronologically', function () {
    $viewer = User::factory()->create();
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $later = report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '800.00'],
        ['account_id' => $income->id, 'credit' => '800.00'],
    ], '2026-07-10', 'CRJ');
    $earlier = report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '200.00'],
        ['account_id' => $income->id, 'credit' => '200.00'],
    ], '2026-07-05', 'CRJ');

    // Excluded: other journal type, other month, draft.
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '111.00'],
        ['account_id' => $income->id, 'credit' => '111.00'],
    ], '2026-07-12', 'GJ');
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '222.00'],
        ['account_id' => $income->id, 'credit' => '222.00'],
    ], '2026-06-20', 'CRJ');
    report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '333.00'],
        ['account_id' => $income->id, 'credit' => '333.00'],
    ], '2026-07-15', 'CRJ', 'draft');

    $this->actingAs($viewer)
        ->get("/reports/journals?journal_type=CRJ&fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/Journals')
            ->where('filters.journal_type', 'CRJ')
            ->has('jevs', 2)
            ->where('jevs.0.jev_no', $earlier->jev_no)
            ->where('jevs.0.date', '2026-07-05')
            ->where('jevs.0.total_debit', '200.00')
            ->where('jevs.0.total_credit', '200.00')
            ->where('jevs.1.jev_no', $later->jev_no)
            ->where('jevs.1.total_debit', '800.00')
            ->has('jevs.1.lines', 2)
            ->where('jevs.1.lines.0.account_code', '10101010')
            ->where('jevs.1.lines.0.debit', '800.00')
            ->where('jevs.1.lines.1.account_code', '40202010')
            ->where('jevs.1.lines.1.credit', '800.00')
            ->where('totals.debit', '1000.00')
            ->where('totals.credit', '1000.00')
        );
});

it('falls back to the general journal for an unknown journal type', function () {
    $viewer = User::factory()->create();
    report_fundCluster();

    $this->actingAs($viewer)
        ->get('/reports/journals?journal_type=BOGUS')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters.journal_type', 'GJ'));
});

it('renders the print view with jev details', function () {
    $viewer = User::factory()->create();
    $fundCluster = report_fundCluster();

    $cash = report_account('10101010');
    $income = report_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $jev = report_jev($fundCluster, $viewer, [
        ['account_id' => $cash->id, 'debit' => '1234.56'],
        ['account_id' => $income->id, 'credit' => '1234.56'],
    ], '2026-07-10', 'CRJ');

    $this->actingAs($viewer)
        ->get("/reports/journals/print?journal_type=CRJ&fund_cluster_id={$fundCluster->id}&year=2026&month=7")
        ->assertOk()
        ->assertSee('Cash Receipts Journal')
        ->assertSee($jev->jev_no)
        ->assertSee('1,234.56');
});
