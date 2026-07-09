<?php

use App\Models\Account;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\OfficialReceipt;
use App\Models\Payee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function dash_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

function dash_payee(string $name = 'ACME Trading'): Payee
{
    return Payee::create([
        'name' => $name,
        'type' => 'supplier',
        'is_active' => true,
    ]);
}

function dash_account(string $code, array $overrides = []): Account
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

function dash_or(FundCluster $fundCluster, User $user, array $overrides = []): OfficialReceipt
{
    static $counter = 0;
    $counter++;

    return OfficialReceipt::create(array_merge([
        'or_no' => sprintf('OR-%05d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan dela Cruz',
        'mode' => 'cash',
        'total_amount' => '100.00',
        'status' => 'issued',
        'collecting_officer_id' => $user->id,
    ], $overrides));
}

function dash_dv(FundCluster $fundCluster, Payee $payee, array $overrides = []): DisbursementVoucher
{
    static $counter = 0;
    $counter++;

    return DisbursementVoucher::create(array_merge([
        'dv_no' => sprintf('01-2026-07-8%03d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payee_id' => $payee->id,
        'particulars' => 'Test disbursement',
        'mode_of_payment' => 'check',
        'gross_amount' => '100.00',
        'total_deductions' => '0.00',
        'net_amount' => '100.00',
        'status' => 'draft',
    ], $overrides));
}

/**
 * @param  list<array{account_id: int, debit?: string, credit?: string}>  $lines
 */
function dash_jev(FundCluster $fundCluster, User $user, string $status, array $lines): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('01-2026-07-7%03d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'particulars' => 'Test journal entry',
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
    $this->get('/dashboard')->assertRedirect('/login');
});

it('renders the dashboard for an authenticated user', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk();
});

it('shows zero stats and empty recent lists when there is no data', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.collections_this_month', '0.00')
            ->where('stats.disbursements_this_month', '0.00')
            ->where('stats.cash_position', '0.00')
            ->where('stats.pending_dvs', 0)
            ->has('recent_dvs', 0)
            ->has('recent_ors', 0)
        );
});

it('computes the dashboard stats from seeded documents', function () {
    $user = User::factory()->create();
    $fundCluster = dash_fundCluster();
    $payee = dash_payee();

    // Collections: issued this month counts; cancelled and last-month ORs do not.
    dash_or($fundCluster, $user, ['total_amount' => '1000.00']);
    dash_or($fundCluster, $user, ['total_amount' => '250.50']);
    dash_or($fundCluster, $user, ['total_amount' => '999.00', 'status' => 'cancelled']);
    dash_or($fundCluster, $user, [
        'total_amount' => '500.00',
        'date' => now()->subMonthNoOverflow()->toDateString(),
    ]);

    // Disbursements: paid with payment_date this month counts; others do not.
    dash_dv($fundCluster, $payee, [
        'status' => 'paid',
        'net_amount' => '800.00',
        'payment_date' => now()->toDateString(),
    ]);
    dash_dv($fundCluster, $payee, [
        'status' => 'paid',
        'net_amount' => '300.00',
        'payment_date' => now()->subMonthNoOverflow()->toDateString(),
    ]);
    dash_dv($fundCluster, $payee, ['status' => 'draft', 'net_amount' => '50.00']);
    dash_dv($fundCluster, $payee, ['status' => 'for_approval', 'net_amount' => '60.00']);
    dash_dv($fundCluster, $payee, ['status' => 'approved', 'net_amount' => '70.00']);
    dash_dv($fundCluster, $payee, ['status' => 'cancelled', 'net_amount' => '80.00']);

    // Cash position: Σ(debit − credit) on 101* accounts of POSTED JEVs only.
    $cash = dash_account('10101010');
    $bank = dash_account('10102020');
    $income = dash_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    dash_jev($fundCluster, $user, 'posted', [
        ['account_id' => $cash->id, 'debit' => '2000.00'],
        ['account_id' => $income->id, 'credit' => '2000.00'],
    ]);
    dash_jev($fundCluster, $user, 'posted', [
        ['account_id' => $income->id, 'debit' => '500.00'],
        ['account_id' => $bank->id, 'credit' => '500.00'],
    ]);
    // Draft JEV on a cash account is ignored.
    dash_jev($fundCluster, $user, 'draft', [
        ['account_id' => $cash->id, 'debit' => '999.00'],
        ['account_id' => $income->id, 'credit' => '999.00'],
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.collections_this_month', '1250.50')
            ->where('stats.disbursements_this_month', '800.00')
            ->where('stats.cash_position', '1500.00')
            ->where('stats.pending_dvs', 3)
            ->has('recent_dvs', 5)
            ->has('recent_ors', 4)
        );
});

it('can report a negative cash position', function () {
    $user = User::factory()->create();
    $fundCluster = dash_fundCluster();

    $cash = dash_account('10101010');
    $expense = dash_account('50201010', ['account_group' => 'expense']);

    dash_jev($fundCluster, $user, 'posted', [
        ['account_id' => $expense->id, 'debit' => '750.25'],
        ['account_id' => $cash->id, 'credit' => '750.25'],
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.cash_position', '-750.25')
        );
});

it('lists the latest five DVs and ORs with payee details', function () {
    $user = User::factory()->create();
    $fundCluster = dash_fundCluster();
    $payee = dash_payee('ACME Trading');

    foreach (range(1, 6) as $i) {
        $dv = dash_dv($fundCluster, $payee, [
            'net_amount' => sprintf('%d.00', $i * 100),
            'created_at' => now()->subMinutes(10 - $i),
        ]);
    }

    foreach (range(1, 6) as $i) {
        $or = dash_or($fundCluster, $user, [
            'payer_name' => "Payer {$i}",
            'total_amount' => sprintf('%d.00', $i * 10),
            'created_at' => now()->subMinutes(10 - $i),
        ]);
    }

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_dvs', 5)
            ->where('recent_dvs.0.dv_no', $dv->dv_no)
            ->where('recent_dvs.0.payee', 'ACME Trading')
            ->where('recent_dvs.0.net_amount', '600.00')
            ->where('recent_dvs.0.status', 'draft')
            ->has('recent_ors', 5)
            ->where('recent_ors.0.or_no', $or->or_no)
            ->where('recent_ors.0.payer_name', 'Payer 6')
            ->where('recent_ors.0.total_amount', '60.00')
            ->where('recent_ors.0.status', 'issued')
        );
});
