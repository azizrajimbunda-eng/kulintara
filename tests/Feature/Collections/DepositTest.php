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
 * @return array{fundCluster: FundCluster, cash: Account, bankGl: Account, bankAccount: BankAccount, cashier: User}
 */
function cold_setup(): array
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

    AccountingPeriod::create(['year' => now()->year, 'month' => now()->month, 'status' => 'open']);

    $cashier = User::factory()->create(['role' => 'cashier']);

    return compact('fundCluster', 'cash', 'bankGl', 'bankAccount', 'cashier');
}

function cold_receipt(FundCluster $fundCluster, User $officer, string $amount, array $overrides = []): OfficialReceipt
{
    static $counter = 0;
    $counter++;

    return OfficialReceipt::create(array_merge([
        'or_no' => sprintf('OR-8%04d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'total_amount' => $amount,
        'status' => 'issued',
        'collecting_officer_id' => $officer->id,
    ], $overrides));
}

it('stores a draft deposit, stamps the ors and computes the total', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $or1 = cold_receipt($fundCluster, $cashier, '100.25');
    $or2 = cold_receipt($fundCluster, $cashier, '200.00');

    $response = $this->actingAs($cashier)->post('/collections/deposits', [
        'bank_account_id' => $bankAccount->id,
        'date' => now()->toDateString(),
        'reference' => 'DS-123',
        'official_receipt_ids' => [$or1->id, $or2->id],
    ]);

    $deposit = Deposit::first();

    expect($deposit)->not->toBeNull();
    $response->assertRedirect(route('collections.deposits.show', $deposit));

    expect($deposit->deposit_no)->toBe('DEP-'.now()->format('Y').'-'.now()->format('m').'-0001')
        ->and($deposit->status)->toBe('draft')
        ->and((string) $deposit->total_amount)->toBe('300.25')
        ->and($deposit->prepared_by)->toBe($cashier->id)
        ->and($or1->refresh()->deposit_id)->toBe($deposit->id)
        ->and($or2->refresh()->deposit_id)->toBe($deposit->id);
});

it('rejects attaching an already deposited or', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $existing = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9001',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '50.00',
        'status' => 'draft',
        'prepared_by' => $cashier->id,
    ]);

    $deposited = cold_receipt($fundCluster, $cashier, '50.00', ['deposit_id' => $existing->id]);

    $this->actingAs($cashier)->post('/collections/deposits', [
        'bank_account_id' => $bankAccount->id,
        'date' => now()->toDateString(),
        'official_receipt_ids' => [$deposited->id],
    ])->assertSessionHasErrors('official_receipt_ids');

    expect(Deposit::count())->toBe(1)
        ->and($deposited->refresh()->deposit_id)->toBe($existing->id);
});

it('rejects attaching a cancelled or', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $cancelled = cold_receipt($fundCluster, $cashier, '50.00', ['status' => 'cancelled']);

    $this->actingAs($cashier)->post('/collections/deposits', [
        'bank_account_id' => $bankAccount->id,
        'date' => now()->toDateString(),
        'official_receipt_ids' => [$cancelled->id],
    ])->assertSessionHasErrors('official_receipt_ids');

    expect(Deposit::count())->toBe(0);
});

it('finalizes a draft deposit and drafts the deposit jev', function () {
    [
        'fundCluster' => $fundCluster,
        'cash' => $cash,
        'bankGl' => $bankGl,
        'bankAccount' => $bankAccount,
        'cashier' => $cashier,
    ] = cold_setup();

    $or = cold_receipt($fundCluster, $cashier, '325.75');

    $this->actingAs($cashier)->post('/collections/deposits', [
        'bank_account_id' => $bankAccount->id,
        'date' => now()->toDateString(),
        'official_receipt_ids' => [$or->id],
    ]);

    $deposit = Deposit::firstOrFail();

    $this->actingAs($cashier)
        ->post("/collections/deposits/{$deposit->id}/finalize")
        ->assertRedirect(route('collections.deposits.show', $deposit));

    $deposit->refresh();

    expect($deposit->status)->toBe('deposited')
        ->and($deposit->journal_entry_voucher_id)->not->toBeNull();

    $jev = JournalEntryVoucher::find($deposit->journal_entry_voucher_id);

    expect($jev->journal_type)->toBe('CRJ')
        ->and($jev->status)->toBe('draft')
        ->and($jev->reference_id)->toBe($deposit->id)
        ->and($jev->lines)->toHaveCount(2);

    $debit = $jev->lines->firstWhere('account_id', $bankGl->id);
    $credit = $jev->lines->firstWhere('account_id', $cash->id);

    expect((string) $debit->debit)->toBe('325.75')
        ->and((string) $debit->credit)->toBe('0.00')
        ->and((string) $credit->credit)->toBe('325.75')
        ->and((string) $credit->debit)->toBe('0.00');
});

it('blocks finalizing a deposit that is not a draft', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9002',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '100.00',
        'status' => 'deposited',
        'prepared_by' => $cashier->id,
    ]);

    $this->actingAs($cashier)
        ->post("/collections/deposits/{$deposit->id}/finalize")
        ->assertStatus(422);
});

it('deletes a draft deposit and un-stamps its ors', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $or = cold_receipt($fundCluster, $cashier, '150.00');

    $this->actingAs($cashier)->post('/collections/deposits', [
        'bank_account_id' => $bankAccount->id,
        'date' => now()->toDateString(),
        'official_receipt_ids' => [$or->id],
    ]);

    $deposit = Deposit::firstOrFail();

    expect($or->refresh()->deposit_id)->toBe($deposit->id);

    $this->actingAs($cashier)
        ->delete("/collections/deposits/{$deposit->id}")
        ->assertRedirect(route('collections.deposits.index'));

    expect(Deposit::find($deposit->id))->toBeNull()
        ->and($or->refresh()->deposit_id)->toBeNull();
});

it('renders the deposit print view', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9009',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '75.00',
        'status' => 'draft',
        'prepared_by' => $cashier->id,
    ]);

    cold_receipt($fundCluster, $cashier, '75.00', ['deposit_id' => $deposit->id]);

    $this->actingAs($cashier)
        ->get("/collections/deposits/{$deposit->id}/print")
        ->assertOk()
        ->assertSee('DEPOSIT SLIP SUMMARY')
        ->assertSee('DEP-2026-07-9009');
});

it('blocks deleting a finalized deposit', function () {
    ['fundCluster' => $fundCluster, 'bankAccount' => $bankAccount, 'cashier' => $cashier] = cold_setup();

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-9003',
        'date' => now()->toDateString(),
        'bank_account_id' => $bankAccount->id,
        'total_amount' => '100.00',
        'status' => 'deposited',
        'prepared_by' => $cashier->id,
    ]);

    $this->actingAs($cashier)
        ->delete("/collections/deposits/{$deposit->id}")
        ->assertStatus(422);

    expect(Deposit::find($deposit->id))->not->toBeNull();
});
