<?php

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use App\Services\PostingService;

function ps_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

function ps_account(string $code, array $overrides = []): Account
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

function ps_period(int $year, int $month, string $status = 'open'): AccountingPeriod
{
    return AccountingPeriod::create(['year' => $year, 'month' => $month, 'status' => $status]);
}

/**
 * @param  list<array{account_id: int, debit?: string, credit?: string}>  $lines
 */
function ps_draftJev(FundCluster $fundCluster, User $user, array $lines, ?string $date = null): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('01-2026-07-9%03d', $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => $date ?? now()->toDateString(),
        'particulars' => 'Test journal entry',
        'journal_type' => 'GJ',
        'status' => 'draft',
        'prepared_by' => $user->id,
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

it('posts a balanced jev in an open period', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ]);

    app(PostingService::class)->post($jev, $user);

    $jev->refresh();

    expect($jev->status)->toBe('posted')
        ->and($jev->posted_by)->toBe($user->id)
        ->and($jev->posted_at)->not->toBeNull();
});

it('rejects an unbalanced jev', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1000.00'],
    ]);

    expect(fn () => app(PostingService::class)->post($jev, $user))
        ->toThrow(DomainException::class, 'not balanced');

    expect($jev->refresh()->status)->toBe('draft');
});

it('rejects posting into a closed accounting period', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(2026, 5, 'closed');

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ], '2026-05-15');

    expect(fn () => app(PostingService::class)->post($jev, $user))
        ->toThrow(DomainException::class, 'not open');
});

it('rejects posting when no accounting period exists for the jev date', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ], '2026-04-15');

    expect(fn () => app(PostingService::class)->post($jev, $user))
        ->toThrow(DomainException::class, 'not open');
});

it('rejects a line carrying both a debit and a credit', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00', 'credit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '0.00'],
    ]);

    expect(fn () => app(PostingService::class)->post($jev, $user))
        ->toThrow(DomainException::class, 'exactly one');
});

it('rejects lines on inactive or non-postable accounts', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $inactive = ps_account('10101010', ['is_active' => false]);
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $inactive->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    expect(fn () => app(PostingService::class)->post($jev, $user))
        ->toThrow(DomainException::class, 'not postable or not active');
});

it('rejects posting a jev that is not a draft', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $service = app(PostingService::class);
    $service->post($jev, $user);

    expect(fn () => $service->post($jev->refresh(), $user))
        ->toThrow(DomainException::class, 'Only draft');
});

it('reverses a posted jev with a posted mirror entry while the original stays posted', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);
    ps_period(now()->year, now()->month);

    $service = app(PostingService::class);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '2500.00'],
        ['account_id' => $income->id, 'credit' => '2500.00'],
    ]);
    $service->post($jev, $user);

    $reversal = $service->reverse($jev->refresh(), $user, 'Encoding error');

    // Mirror-only reversal: both stay posted and net to zero in reports.
    expect($jev->refresh()->status)->toBe('posted')
        ->and($reversal->status)->toBe('posted')
        ->and($reversal->journal_type)->toBe('GJ')
        ->and($reversal->reversal_of_id)->toBe($jev->id)
        ->and($reversal->particulars)->toBe("Reversal of {$jev->jev_no}: Encoding error")
        ->and($reversal->date->toDateString())->toBe(now()->toDateString())
        ->and($reversal->jev_no)->toBe('01-'.now()->format('Y').'-'.now()->format('m').'-0001');

    $lines = $reversal->lines->keyBy('account_id');

    expect((string) $lines[$cash->id]->credit)->toBe('2500.00')
        ->and((string) $lines[$cash->id]->debit)->toBe('0.00')
        ->and((string) $lines[$income->id]->debit)->toBe('2500.00')
        ->and((string) $lines[$income->id]->credit)->toBe('0.00');
});

it('rejects reversing a jev that is not posted', function () {
    $fundCluster = ps_fundCluster();
    $user = User::factory()->create(['role' => 'accountant']);
    $cash = ps_account('10101010');
    $income = ps_account('40202010', ['account_group' => 'income', 'normal_balance' => 'credit']);

    $jev = ps_draftJev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    expect(fn () => app(PostingService::class)->reverse($jev, $user, 'Nope'))
        ->toThrow(DomainException::class, 'Only posted');
});
