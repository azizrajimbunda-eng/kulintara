<?php

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Deposit;
use App\Models\DisbursementVoucher;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\OfficialReceipt;
use App\Models\Payee;
use App\Models\User;
use App\Services\PostingService;

function psd_setup(): array
{
    $fundCluster = FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
    $user = User::factory()->create(['role' => 'accountant']);

    $cashCollecting = Account::create([
        'code' => '10101010', 'title' => 'Cash - Collecting Officers',
        'account_group' => 'asset', 'normal_balance' => 'debit',
    ]);

    $cashInBank = Account::create([
        'code' => '10102020', 'title' => 'Cash in Bank - Local Currency, Current Account',
        'account_group' => 'asset', 'normal_balance' => 'debit',
    ]);

    $bankAccount = BankAccount::create([
        'name' => 'Payroll Account', 'bank_name' => 'LBP', 'account_no' => '0012-3456-78',
        'fund_cluster_id' => $fundCluster->id, 'account_id' => $cashInBank->id, 'is_active' => true,
    ]);

    return [$fundCluster, $user, $cashCollecting, $cashInBank, $bankAccount];
}

function psd_jevIsBalanced(JournalEntryVoucher $jev): array
{
    $totalDebit = '0.00';
    $totalCredit = '0.00';

    foreach ($jev->lines as $line) {
        $totalDebit = bcadd($totalDebit, (string) $line->debit, 2);
        $totalCredit = bcadd($totalCredit, (string) $line->credit, 2);
    }

    return [$totalDebit, $totalCredit];
}

function psd_dv(FundCluster $fundCluster, User $user, array $attributes = []): DisbursementVoucher
{
    $payee = Payee::create(['name' => 'ABC Supplies', 'type' => 'supplier', 'is_active' => true]);

    return DisbursementVoucher::create(array_merge([
        'dv_no' => '01-2026-07-0001',
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-01',
        'payee_id' => $payee->id,
        'particulars' => 'Office supplies for Q3',
        'mode_of_payment' => 'check',
        'gross_amount' => '10000.00',
        'total_deductions' => '1200.00',
        'net_amount' => '8800.00',
        'status' => 'approved',
        'payment_date' => '2026-07-10',
    ], $attributes));
}

it('drafts a balanced CkDJ jev from a check disbursement', function () {
    [$fundCluster, $user, , $cashInBank, $bankAccount] = psd_setup();

    $expense = Account::create([
        'code' => '50203010', 'title' => 'Office Supplies Expense',
        'account_group' => 'expense', 'normal_balance' => 'debit',
    ]);
    $dueToBir = Account::create([
        'code' => '20201010', 'title' => 'Due to BIR',
        'account_group' => 'liability', 'normal_balance' => 'credit',
    ]);

    $dv = psd_dv($fundCluster, $user, ['bank_account_id' => $bankAccount->id]);
    $dv->lines()->create(['account_id' => $expense->id, 'amount' => '10000.00', 'line_no' => 1]);
    $dv->deductions()->create(['account_id' => $dueToBir->id, 'description' => 'EWT 1%', 'amount' => '1200.00', 'line_no' => 1]);

    $jev = app(PostingService::class)->draftFromDisbursement($dv, $user);

    [$totalDebit, $totalCredit] = psd_jevIsBalanced($jev);

    expect($jev->journal_type)->toBe('CkDJ')
        ->and($jev->status)->toBe('draft')
        ->and($jev->jev_no)->toBe('01-2026-07-0001')
        ->and($jev->fund_cluster_id)->toBe($fundCluster->id)
        ->and($jev->reference_type)->toBe($dv->getMorphClass())
        ->and($jev->reference_id)->toBe($dv->id)
        ->and($totalDebit)->toBe('10000.00')
        ->and($totalCredit)->toBe('10000.00')
        ->and($dv->refresh()->journal_entry_voucher_id)->toBe($jev->id);

    $lines = $jev->lines->keyBy('account_id');

    expect((string) $lines[$expense->id]->debit)->toBe('10000.00')
        ->and((string) $lines[$dueToBir->id]->credit)->toBe('1200.00')
        ->and((string) $lines[$cashInBank->id]->credit)->toBe('8800.00');
});

it('drafts a CDJ jev crediting cash-collecting officers for a cash disbursement', function () {
    [$fundCluster, $user, $cashCollecting] = psd_setup();

    $expense = Account::create([
        'code' => '50203010', 'title' => 'Office Supplies Expense',
        'account_group' => 'expense', 'normal_balance' => 'debit',
    ]);

    $dv = psd_dv($fundCluster, $user, [
        'mode_of_payment' => 'cash',
        'gross_amount' => '500.00',
        'total_deductions' => '0.00',
        'net_amount' => '500.00',
    ]);
    $dv->lines()->create(['account_id' => $expense->id, 'amount' => '500.00', 'line_no' => 1]);

    $jev = app(PostingService::class)->draftFromDisbursement($dv, $user);

    $lines = $jev->lines->keyBy('account_id');

    expect($jev->journal_type)->toBe('CDJ')
        ->and((string) $lines[$cashCollecting->id]->credit)->toBe('500.00')
        ->and((string) $lines[$expense->id]->debit)->toBe('500.00');
});

it('drafts a CDJ jev for an ada disbursement through the bank account', function () {
    [$fundCluster, $user, , $cashInBank, $bankAccount] = psd_setup();

    $expense = Account::create([
        'code' => '50203010', 'title' => 'Office Supplies Expense',
        'account_group' => 'expense', 'normal_balance' => 'debit',
    ]);

    $dv = psd_dv($fundCluster, $user, [
        'mode_of_payment' => 'ada',
        'bank_account_id' => $bankAccount->id,
        'gross_amount' => '2000.00',
        'total_deductions' => '0.00',
        'net_amount' => '2000.00',
    ]);
    $dv->lines()->create(['account_id' => $expense->id, 'amount' => '2000.00', 'line_no' => 1]);

    $jev = app(PostingService::class)->draftFromDisbursement($dv, $user);

    $lines = $jev->lines->keyBy('account_id');

    expect($jev->journal_type)->toBe('CDJ')
        ->and((string) $lines[$cashInBank->id]->credit)->toBe('2000.00');
});

it('rejects drafting from a dv whose lines do not match the gross amount', function () {
    [$fundCluster, $user, , , $bankAccount] = psd_setup();

    $expense = Account::create([
        'code' => '50203010', 'title' => 'Office Supplies Expense',
        'account_group' => 'expense', 'normal_balance' => 'debit',
    ]);
    $dueToBir = Account::create([
        'code' => '20201010', 'title' => 'Due to BIR',
        'account_group' => 'liability', 'normal_balance' => 'credit',
    ]);

    $dv = psd_dv($fundCluster, $user, ['bank_account_id' => $bankAccount->id]);
    $dv->lines()->create(['account_id' => $expense->id, 'amount' => '9000.00', 'line_no' => 1]);
    $dv->deductions()->create(['account_id' => $dueToBir->id, 'description' => 'EWT', 'amount' => '1200.00', 'line_no' => 1]);

    expect(fn () => app(PostingService::class)->draftFromDisbursement($dv, $user))
        ->toThrow(DomainException::class, 'gross amount');
});

it('drafts a balanced CRJ jev from an official receipt collection', function () {
    [$fundCluster, $user, $cashCollecting] = psd_setup();

    $income = Account::create([
        'code' => '40202010', 'title' => 'Rent/Lease Income',
        'account_group' => 'income', 'normal_balance' => 'credit',
    ]);
    $otherIncome = Account::create([
        'code' => '40201010', 'title' => 'Permit Fees',
        'account_group' => 'income', 'normal_balance' => 'credit',
    ]);

    $or = OfficialReceipt::create([
        'or_no' => '7000001',
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-05',
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'total_amount' => '3500.00',
        'status' => 'issued',
        'collecting_officer_id' => $user->id,
    ]);
    $or->lines()->create(['account_id' => $income->id, 'amount' => '2000.00', 'line_no' => 1]);
    $or->lines()->create(['account_id' => $otherIncome->id, 'amount' => '1500.00', 'line_no' => 2]);

    $jev = app(PostingService::class)->draftFromCollection($or, $user);

    [$totalDebit, $totalCredit] = psd_jevIsBalanced($jev);

    $lines = $jev->lines->keyBy('account_id');

    expect($jev->journal_type)->toBe('CRJ')
        ->and($jev->status)->toBe('draft')
        ->and($jev->reference_type)->toBe($or->getMorphClass())
        ->and($jev->reference_id)->toBe($or->id)
        ->and($totalDebit)->toBe('3500.00')
        ->and($totalCredit)->toBe('3500.00')
        ->and((string) $lines[$cashCollecting->id]->debit)->toBe('3500.00')
        ->and((string) $lines[$income->id]->credit)->toBe('2000.00')
        ->and((string) $lines[$otherIncome->id]->credit)->toBe('1500.00')
        ->and($or->refresh()->journal_entry_voucher_id)->toBe($jev->id);
});

it('drafts a balanced CRJ jev from a deposit', function () {
    [$fundCluster, $user, $cashCollecting, $cashInBank, $bankAccount] = psd_setup();

    $deposit = Deposit::create([
        'deposit_no' => 'DEP-2026-07-0001',
        'date' => '2026-07-06',
        'bank_account_id' => $bankAccount->id,
        'reference' => 'DS-1234',
        'total_amount' => '3500.00',
        'status' => 'draft',
        'prepared_by' => $user->id,
    ]);

    $jev = app(PostingService::class)->draftFromDeposit($deposit, $user);

    [$totalDebit, $totalCredit] = psd_jevIsBalanced($jev);

    $lines = $jev->lines->keyBy('account_id');

    expect($jev->journal_type)->toBe('CRJ')
        ->and($jev->status)->toBe('draft')
        ->and($jev->fund_cluster_id)->toBe($bankAccount->fund_cluster_id)
        ->and($jev->reference_type)->toBe($deposit->getMorphClass())
        ->and($jev->reference_id)->toBe($deposit->id)
        ->and($totalDebit)->toBe('3500.00')
        ->and($totalCredit)->toBe('3500.00')
        ->and((string) $lines[$cashInBank->id]->debit)->toBe('3500.00')
        ->and((string) $lines[$cashCollecting->id]->credit)->toBe('3500.00')
        ->and($deposit->refresh()->journal_entry_voucher_id)->toBe($jev->id);
});

it('rejects a cash collection draft when the cash-collecting officers account is missing', function () {
    $fundCluster = FundCluster::create(['code' => '02', 'name' => 'Foreign-Assisted Projects Fund', 'is_active' => true]);
    $user = User::factory()->create(['role' => 'cashier']);

    $income = Account::create([
        'code' => '40202010', 'title' => 'Rent/Lease Income',
        'account_group' => 'income', 'normal_balance' => 'credit',
    ]);

    $or = OfficialReceipt::create([
        'or_no' => '7000002',
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-05',
        'payer_name' => 'Juan Dela Cruz',
        'mode' => 'cash',
        'total_amount' => '100.00',
        'status' => 'issued',
        'collecting_officer_id' => $user->id,
    ]);
    $or->lines()->create(['account_id' => $income->id, 'amount' => '100.00', 'line_no' => 1]);

    expect(fn () => app(PostingService::class)->draftFromCollection($or, $user))
        ->toThrow(DomainException::class, '10101010');
});
