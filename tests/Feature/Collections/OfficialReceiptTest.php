<?php

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\BankAccount;
use App\Models\Deposit;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\OfficialReceipt;
use App\Models\User;

/**
 * @return array{fundCluster: FundCluster, cash: Account, income: Account, cashier: User}
 */
function colr_setup(): array
{
    $fundCluster = FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);

    $cash = Account::create([
        'code' => '10101010',
        'title' => 'Cash - Collecting Officers',
        'account_group' => 'asset',
        'normal_balance' => 'debit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ]);

    $income = Account::create([
        'code' => '40202010',
        'title' => 'Rent/Lease Income',
        'account_group' => 'income',
        'normal_balance' => 'credit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ]);

    AccountingPeriod::create(['year' => now()->year, 'month' => now()->month, 'status' => 'open']);

    $cashier = User::factory()->create(['role' => 'cashier']);

    return compact('fundCluster', 'cash', 'income', 'cashier');
}

function colr_receipt(FundCluster $fundCluster, User $officer, array $overrides = []): OfficialReceipt
{
    static $counter = 0;
    $counter++;

    return OfficialReceipt::create(array_merge([
        'or_no' => sprintf('OR-9%04d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'total_amount' => '100.00',
        'status' => 'issued',
        'collecting_officer_id' => $officer->id,
    ], $overrides));
}

it('stores an issued official receipt and drafts a CRJ jev', function () {
    ['fundCluster' => $fundCluster, 'cash' => $cash, 'income' => $income, 'cashier' => $cashier] = colr_setup();

    $fees = Account::create([
        'code' => '40201010',
        'title' => 'Permit Fees',
        'account_group' => 'income',
        'normal_balance' => 'credit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ]);

    $response = $this->actingAs($cashier)->post('/collections/ors', [
        'or_no' => '0001234',
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan Dela Cruz',
        'payer_address' => 'Cotabato City',
        'mode' => 'cash',
        'lines' => [
            ['account_id' => $income->id, 'amount' => '1500.00'],
            ['account_id' => $fees->id, 'amount' => '500.50'],
        ],
    ]);

    $or = OfficialReceipt::where('or_no', '0001234')->first();

    expect($or)->not->toBeNull();
    $response->assertRedirect(route('collections.ors.show', $or));

    expect($or->status)->toBe('issued')
        ->and((string) $or->total_amount)->toBe('2000.50')
        ->and($or->collecting_officer_id)->toBe($cashier->id)
        ->and($or->lines)->toHaveCount(2)
        ->and($or->journal_entry_voucher_id)->not->toBeNull();

    $jev = JournalEntryVoucher::find($or->journal_entry_voucher_id);

    expect($jev->journal_type)->toBe('CRJ')
        ->and($jev->status)->toBe('draft')
        ->and($jev->reference_id)->toBe($or->id)
        ->and($jev->lines)->toHaveCount(3);

    $debit = $jev->lines->firstWhere('account_id', $cash->id);

    expect((string) $debit->debit)->toBe('2000.50')
        ->and((string) $debit->credit)->toBe('0.00')
        ->and((string) $jev->lines->firstWhere('account_id', $income->id)->credit)->toBe('1500.00')
        ->and((string) $jev->lines->firstWhere('account_id', $fees->id)->credit)->toBe('500.50');
});

it('rejects a duplicate or_no', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colr_setup();

    colr_receipt($fundCluster, $cashier, ['or_no' => '0009999']);

    $response = $this->actingAs($cashier)->post('/collections/ors', [
        'or_no' => '0009999',
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Maria Clara',
        'mode' => 'cash',
        'lines' => [
            ['account_id' => $income->id, 'amount' => '100.00'],
        ],
    ]);

    $response->assertSessionHasErrors('or_no');

    expect(OfficialReceipt::where('or_no', '0009999')->count())->toBe(1);
});

it('requires check details for check collections', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colr_setup();

    $this->actingAs($cashier)->post('/collections/ors', [
        'or_no' => '0002000',
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Maria Clara',
        'mode' => 'check',
        'lines' => [
            ['account_id' => $income->id, 'amount' => '100.00'],
        ],
    ])->assertSessionHasErrors('check_details');
});

it('cancels an or with a draft jev by deleting the jev', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colr_setup();

    $this->actingAs($cashier)->post('/collections/ors', [
        'or_no' => '0003000',
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'lines' => [
            ['account_id' => $income->id, 'amount' => '750.00'],
        ],
    ]);

    $or = OfficialReceipt::where('or_no', '0003000')->firstOrFail();
    $jevId = $or->journal_entry_voucher_id;

    expect($jevId)->not->toBeNull()
        ->and(JournalEntryVoucher::find($jevId)->status)->toBe('draft');

    $this->actingAs($cashier)
        ->post("/collections/ors/{$or->id}/cancel")
        ->assertRedirect(route('collections.ors.show', $or));

    $or->refresh();

    expect($or->status)->toBe('cancelled')
        ->and($or->journal_entry_voucher_id)->toBeNull()
        ->and(JournalEntryVoucher::find($jevId))->toBeNull();
});

it('blocks cancelling a deposited or', function () {
    ['fundCluster' => $fundCluster, 'cash' => $cash, 'cashier' => $cashier] = colr_setup();

    $bankAccount = BankAccount::create([
        'name' => 'LBP Current Account',
        'bank_name' => 'Land Bank of the Philippines',
        'account_no' => '0001-2345-67',
        'fund_cluster_id' => $fundCluster->id,
        'account_id' => $cash->id,
        'is_active' => true,
    ]);

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9001',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '100.00',
        'status' => 'draft',
        'prepared_by' => $cashier->id,
    ]);

    $or = colr_receipt($fundCluster, $cashier, ['deposit_id' => $deposit->id]);

    $this->actingAs($cashier)
        ->post("/collections/ors/{$or->id}/cancel")
        ->assertStatus(422);

    expect($or->refresh()->status)->toBe('issued');
});

it('renders the or print view', function () {
    ['fundCluster' => $fundCluster, 'income' => $income, 'cashier' => $cashier] = colr_setup();

    $or = colr_receipt($fundCluster, $cashier, ['or_no' => '0004000', 'total_amount' => '100.00']);
    $or->lines()->create(['account_id' => $income->id, 'amount' => '100.00', 'line_no' => 1]);

    $this->actingAs($cashier)
        ->get("/collections/ors/{$or->id}/print")
        ->assertOk()
        ->assertSee('OFFICIAL RECEIPT')
        ->assertSee('0004000')
        ->assertSee('Rent/Lease Income');
});

it('blocks a budget officer from the collections module', function () {
    colr_setup();

    $budgetOfficer = User::factory()->create(['role' => 'budget_officer']);

    $this->actingAs($budgetOfficer)->get('/collections/ors')->assertForbidden();
});

it('lets a cashier browse and issue official receipts', function () {
    ['fundCluster' => $fundCluster, 'cashier' => $cashier] = colr_setup();

    colr_receipt($fundCluster, $cashier);

    $this->actingAs($cashier)->get('/collections/ors')->assertOk();
    $this->actingAs($cashier)->get('/collections/ors/create')->assertOk();
});
