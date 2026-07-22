<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Seeding helpers shared by the report suites.
 *
 * These lived as four near-identical copies (tbr_*, led_*, jrn_*, csv_*),
 * which meant a new required column on journal_entry_vouchers had to be
 * applied in four places. The old copies each salted their jev_no with a
 * different digit to avoid unique-constraint collisions between files; one
 * shared counter makes that unnecessary.
 */
function report_fundCluster(string $code = '01', string $name = 'Regular Agency Fund'): FundCluster
{
    return FundCluster::create([
        'code' => $code,
        'name' => $name,
        'is_active' => true,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function report_account(string $code, array $overrides = []): Account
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
 * @param  list<array{account_id: int, debit?: string, credit?: string, particulars?: string}>  $lines
 */
function report_jev(
    FundCluster $fundCluster,
    User $user,
    array $lines,
    string $date,
    string $journalType = 'GJ',
    string $status = 'posted',
    ?string $particulars = null,
): JournalEntryVoucher {
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('%s-%s-%04d', $fundCluster->code, str_replace('-', '', $date), $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => $date,
        'particulars' => $particulars ?? "Report test entry {$counter}",
        'journal_type' => $journalType,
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
            'particulars' => $line['particulars'] ?? null,
            'line_no' => $index + 1,
        ]);
    }

    return $jev;
}
