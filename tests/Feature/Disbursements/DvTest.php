<?php

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\ObligationRequest;
use App\Models\Payee;
use App\Models\User;
use Database\Factories\AccountFactory;
use Database\Factories\PayeeFactory;

function dv_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

/**
 * @return array{fc: FundCluster, payee: Payee, expense: Account, bir: Account, accountant: User}
 */
function dv_baseData(): array
{
    return [
        'fc' => dv_fundCluster(),
        'payee' => PayeeFactory::new()->supplier()->create(),
        'expense' => AccountFactory::new()->expense()->create(['title' => 'Office Supplies Expense']),
        'bir' => AccountFactory::new()->liability()->create(['title' => 'Due to BIR']),
        'accountant' => User::factory()->create(['role' => 'accountant']),
    ];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dv_payload(FundCluster $fc, Payee $payee, Account $expense, Account $bir, array $overrides = []): array
{
    return array_merge([
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-03',
        'payee_id' => $payee->id,
        'obligation_request_id' => null,
        'particulars' => 'Payment of office supplies',
        'mode_of_payment' => 'check',
        'lines' => [
            ['account_id' => $expense->id, 'amount' => '1000.00'],
            ['account_id' => $expense->id, 'amount' => '500.50'],
        ],
        'deductions' => [
            ['account_id' => $bir->id, 'description' => 'EWT 1%', 'amount' => '15.00'],
        ],
    ], $overrides);
}

function dv_bankAccount(FundCluster $fc, Account $glAccount): BankAccount
{
    static $counter = 0;
    $counter++;

    return BankAccount::create([
        'name' => "LBP Current Account {$counter}",
        'bank_name' => 'Land Bank of the Philippines',
        'account_no' => sprintf('0000-0000-%02d', $counter),
        'fund_cluster_id' => $fc->id,
        'account_id' => $glAccount->id,
        'is_active' => true,
    ]);
}

/**
 * Create a DV directly in the database (bypassing HTTP) for guard tests.
 *
 * @param  array<string, mixed>  $overrides
 */
function dv_makeDv(FundCluster $fc, Payee $payee, Account $expense, array $overrides = []): DisbursementVoucher
{
    static $counter = 0;
    $counter++;

    $dv = DisbursementVoucher::create(array_merge([
        'dv_no' => sprintf('01-2026-07-9%03d', $counter),
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-03',
        'payee_id' => $payee->id,
        'particulars' => 'Test disbursement',
        'mode_of_payment' => 'check',
        'gross_amount' => '1000.00',
        'total_deductions' => '0.00',
        'net_amount' => '1000.00',
        'status' => 'draft',
    ], $overrides));

    $dv->lines()->create(['account_id' => $expense->id, 'amount' => '1000.00', 'line_no' => 1]);

    return $dv;
}

it('creates a draft dv with computed gross, deductions and net amounts', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $response = $this->actingAs($accountant)
        ->post('/disbursements/dvs', dv_payload($fc, $payee, $expense, $bir));

    $dv = DisbursementVoucher::firstOrFail();

    $response->assertRedirect("/disbursements/dvs/{$dv->id}");

    expect($dv->dv_no)->toBe('01-2026-07-0001')
        ->and((string) $dv->gross_amount)->toBe('1500.50')
        ->and((string) $dv->total_deductions)->toBe('15.00')
        ->and((string) $dv->net_amount)->toBe('1485.50')
        ->and($dv->status)->toBe('draft')
        ->and($dv->lines)->toHaveCount(2)
        ->and($dv->deductions)->toHaveCount(1)
        ->and((string) $dv->deductions->first()->amount)->toBe('15.00');
});

it('rejects a dv whose deductions leave no positive net amount', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $payload = dv_payload($fc, $payee, $expense, $bir, [
        'lines' => [['account_id' => $expense->id, 'amount' => '100.00']],
        'deductions' => [['account_id' => $bir->id, 'description' => 'EWT', 'amount' => '100.00']],
    ]);

    $this->actingAs($accountant)
        ->from('/disbursements/dvs/create')
        ->post('/disbursements/dvs', $payload)
        ->assertRedirect('/disbursements/dvs/create')
        ->assertSessionHasErrors('deductions');

    expect(DisbursementVoucher::count())->toBe(0);
});

it('runs submit, approve and pay for a check dv and drafts a balanced CkDJ jev', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $cashInBank = AccountFactory::new()->asset()->create(['code' => '10104040', 'title' => 'Cash in Bank - LCCA']);
    $bank = dv_bankAccount($fc, $cashInBank);

    $this->actingAs($accountant)->post('/disbursements/dvs', dv_payload($fc, $payee, $expense, $bir));
    $dv = DisbursementVoucher::firstOrFail();

    // Submit: draft → for_approval, certified_by set.
    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/submit")->assertRedirect();
    $dv->refresh();
    expect($dv->status)->toBe('for_approval')
        ->and($dv->certified_by)->toBe($accountant->id);

    // Approve: for_approval → approved, approved_by set.
    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/approve")->assertRedirect();
    $dv->refresh();
    expect($dv->status)->toBe('approved')
        ->and($dv->approved_by)->toBe($accountant->id);

    // Pay: approved → paid, payment fields set, draft JEV created.
    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/pay", [
        'payment_date' => '2026-07-03',
        'payment_reference' => 'CHK-000123',
        'bank_account_id' => $bank->id,
    ])->assertRedirect("/disbursements/dvs/{$dv->id}");

    $dv->refresh();
    expect($dv->status)->toBe('paid')
        ->and($dv->payment_date->toDateString())->toBe('2026-07-03')
        ->and($dv->payment_reference)->toBe('CHK-000123')
        ->and($dv->bank_account_id)->toBe($bank->id)
        ->and($dv->journal_entry_voucher_id)->not->toBeNull();

    $jev = JournalEntryVoucher::findOrFail($dv->journal_entry_voucher_id);
    expect($jev->status)->toBe('draft')
        ->and($jev->journal_type)->toBe('CkDJ')
        ->and($jev->fund_cluster_id)->toBe($fc->id);

    $lines = $jev->lines;
    $totalDebit = $lines->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->debit, 2), '0.00');
    $totalCredit = $lines->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->credit, 2), '0.00');

    expect($totalDebit)->toBe('1500.50')
        ->and($totalCredit)->toBe('1500.50');

    // Dr: charges to the expense account.
    $expenseDebit = $lines->where('account_id', $expense->id)
        ->reduce(fn (string $carry, $line) => bcadd($carry, (string) $line->debit, 2), '0.00');
    expect($expenseDebit)->toBe('1500.50');

    // Cr: deduction to Due to BIR; Cr: net to the bank's GL account.
    expect((string) $lines->firstWhere('account_id', $bir->id)->credit)->toBe('15.00')
        ->and((string) $lines->firstWhere('account_id', $cashInBank->id)->credit)->toBe('1485.50');
});

it('drafts a CDJ jev crediting cash-collecting officers when paying a cash dv', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $cashCollecting = AccountFactory::new()->asset()->create([
        'code' => '10101010',
        'title' => 'Cash - Collecting Officers',
    ]);

    $this->actingAs($accountant)->post('/disbursements/dvs', dv_payload($fc, $payee, $expense, $bir, [
        'mode_of_payment' => 'cash',
        'lines' => [['account_id' => $expense->id, 'amount' => '800.00']],
        'deductions' => [],
    ]));

    $dv = DisbursementVoucher::firstOrFail();
    expect($dv->mode_of_payment)->toBe('cash');

    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/submit");
    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/approve");
    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/pay", [
        'payment_date' => '2026-07-03',
        'payment_reference' => 'OR-4455',
    ])->assertRedirect("/disbursements/dvs/{$dv->id}");

    $dv->refresh();
    expect($dv->status)->toBe('paid')
        ->and($dv->bank_account_id)->toBeNull();

    $jev = JournalEntryVoucher::findOrFail($dv->journal_entry_voucher_id);
    expect($jev->status)->toBe('draft')
        ->and($jev->journal_type)->toBe('CDJ');

    expect((string) $jev->lines->firstWhere('account_id', $expense->id)->debit)->toBe('800.00')
        ->and((string) $jev->lines->firstWhere('account_id', $cashCollecting->id)->credit)->toBe('800.00');
});

it('rejects paying a dv that is not approved', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense, ['status' => 'draft']);

    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/pay", [
        'payment_date' => '2026-07-03',
        'payment_reference' => 'CHK-1',
    ])->assertForbidden();

    expect($dv->refresh()->status)->toBe('draft')
        ->and(JournalEntryVoucher::count())->toBe(0);
});

it('rejects cancelling a paid dv', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense, [
        'status' => 'paid',
        'payment_date' => '2026-07-03',
        'payment_reference' => 'CHK-9',
    ]);

    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/cancel")->assertForbidden();

    expect($dv->refresh()->status)->toBe('paid');
});

it('cancels a dv that is not yet paid', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense, ['status' => 'approved']);

    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/cancel")->assertRedirect();

    expect($dv->refresh()->status)->toBe('cancelled');
});

it('only allows editing and updating draft dvs', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense, ['status' => 'for_approval']);

    $this->actingAs($accountant)->get("/disbursements/dvs/{$dv->id}/edit")->assertForbidden();

    $payload = dv_payload($fc, $payee, $expense, $bir);
    unset($payload['fund_cluster_id']);

    $this->actingAs($accountant)->put("/disbursements/dvs/{$dv->id}", $payload)->assertForbidden();
});

it('updates a draft dv, replacing lines and deductions and recomputing amounts', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense);

    $payload = dv_payload($fc, $payee, $expense, $bir, [
        'particulars' => 'Revised particulars',
        'lines' => [['account_id' => $expense->id, 'amount' => '2000.00']],
        'deductions' => [
            ['account_id' => $bir->id, 'description' => 'EWT 2%', 'amount' => '40.00'],
        ],
    ]);
    unset($payload['fund_cluster_id']);

    $this->actingAs($accountant)
        ->put("/disbursements/dvs/{$dv->id}", $payload)
        ->assertRedirect("/disbursements/dvs/{$dv->id}");

    $dv->refresh();
    expect((string) $dv->gross_amount)->toBe('2000.00')
        ->and((string) $dv->total_deductions)->toBe('40.00')
        ->and((string) $dv->net_amount)->toBe('1960.00')
        ->and($dv->particulars)->toBe('Revised particulars')
        ->and($dv->lines)->toHaveCount(1)
        ->and($dv->deductions)->toHaveCount(1);
});

it('deletes only draft dvs', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $draft = dv_makeDv($fc, $payee, $expense);
    $approved = dv_makeDv($fc, $payee, $expense, ['status' => 'approved']);

    $this->actingAs($accountant)->delete("/disbursements/dvs/{$draft->id}")->assertRedirect('/disbursements/dvs');
    $this->actingAs($accountant)->delete("/disbursements/dvs/{$approved->id}")->assertForbidden();

    expect(DisbursementVoucher::find($draft->id))->toBeNull()
        ->and(DisbursementVoucher::find($approved->id))->not->toBeNull();
});

it('lets a cashier record payment but not create dvs', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $cashier = User::factory()->create(['role' => 'cashier']);

    $cashInBank = AccountFactory::new()->asset()->create(['code' => '10104040', 'title' => 'Cash in Bank - LCCA']);
    $bank = dv_bankAccount($fc, $cashInBank);

    $this->actingAs($cashier)->get('/disbursements/dvs/create')->assertForbidden();
    $this->actingAs($cashier)->post('/disbursements/dvs', [])->assertForbidden();

    $dv = dv_makeDv($fc, $payee, $expense, [
        'status' => 'approved',
        'certified_by' => $accountant->id,
        'approved_by' => $accountant->id,
    ]);

    $this->actingAs($cashier)->post("/disbursements/dvs/{$dv->id}/pay", [
        'payment_date' => '2026-07-03',
        'payment_reference' => 'CHK-777',
        'bank_account_id' => $bank->id,
    ])->assertRedirect("/disbursements/dvs/{$dv->id}");

    expect($dv->refresh()->status)->toBe('paid');
});

it('rejects paying with a bank account from another fund cluster', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $otherFc = FundCluster::create(['code' => '07', 'name' => 'Trust Receipts', 'is_active' => true]);
    $otherBank = dv_bankAccount($otherFc, AccountFactory::new()->asset()->create());

    $dv = dv_makeDv($fc, $payee, $expense, ['status' => 'approved']);

    $this->actingAs($accountant)->post("/disbursements/dvs/{$dv->id}/pay", [
        'payment_date' => '2026-07-03',
        'payment_reference' => 'CHK-1',
        'bank_account_id' => $otherBank->id,
    ])->assertSessionHasErrors('bank_account_id');

    expect($dv->refresh()->status)->toBe('approved');
});

it('forbids viewers from the dv index', function () {
    $viewer = User::factory()->create(['role' => 'viewer']);

    $this->actingAs($viewer)->get('/disbursements/dvs')->assertForbidden();
});

it('shows the dv index with filters to an accountant', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    dv_makeDv($fc, $payee, $expense);
    dv_makeDv($fc, $payee, $expense, ['status' => 'approved']);

    $this->actingAs($accountant)
        ->get('/disbursements/dvs?status=approved')
        ->assertOk();
});

it('renders the printable dv view', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'accountant' => $accountant] = dv_baseData();

    $dv = dv_makeDv($fc, $payee, $expense);

    $this->actingAs($accountant)
        ->get("/disbursements/dvs/{$dv->id}/print")
        ->assertOk()
        ->assertSee($dv->dv_no)
        ->assertSee($payee->name);
});

/**
 * An obligated ORS for guard tests around the obligation balance.
 */
function dv_obligatedOrs(FundCluster $fc, Payee $payee, User $user, string $total = '10000.00'): ObligationRequest
{
    static $counter = 0;
    $counter++;

    return ObligationRequest::create([
        'ors_no' => sprintf('%s-2026-8%04d', $fc->code, $counter),
        'fund_cluster_id' => $fc->id,
        'date' => '2026-07-01',
        'payee_id' => $payee->id,
        'particulars' => 'Test obligation',
        'status' => 'obligated',
        'total_amount' => $total,
        'requested_by' => $user->id,
    ]);
}

it('rejects a dv whose gross exceeds the remaining obligation balance', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();
    $ors = dv_obligatedOrs($fc, $payee, $accountant, '10000.00');

    dv_makeDv($fc, $payee, $expense, [
        'obligation_request_id' => $ors->id,
        'gross_amount' => '8000.00',
        'net_amount' => '8000.00',
    ]);

    $payload = dv_payload($fc, $payee, $expense, $bir, [
        'obligation_request_id' => $ors->id,
        'lines' => [['account_id' => $expense->id, 'amount' => '2500.00']],
        'deductions' => [],
    ]);

    $this->actingAs($accountant)
        ->post('/disbursements/dvs', $payload)
        ->assertSessionHasErrors('obligation_request_id');

    // Within the remaining 2,000.00 it goes through.
    $payload['lines'] = [['account_id' => $expense->id, 'amount' => '2000.00']];

    $this->actingAs($accountant)
        ->post('/disbursements/dvs', $payload)
        ->assertSessionHasNoErrors();
});

it('does not count cancelled dvs against the obligation balance', function () {
    ['fc' => $fc, 'payee' => $payee, 'expense' => $expense, 'bir' => $bir, 'accountant' => $accountant] = dv_baseData();
    $ors = dv_obligatedOrs($fc, $payee, $accountant, '10000.00');

    dv_makeDv($fc, $payee, $expense, [
        'obligation_request_id' => $ors->id,
        'gross_amount' => '8000.00',
        'net_amount' => '8000.00',
        'status' => 'cancelled',
    ]);

    $payload = dv_payload($fc, $payee, $expense, $bir, [
        'obligation_request_id' => $ors->id,
        'lines' => [['account_id' => $expense->id, 'amount' => '9000.00']],
        'deductions' => [],
    ]);

    $this->actingAs($accountant)
        ->post('/disbursements/dvs', $payload)
        ->assertSessionHasNoErrors();
});
