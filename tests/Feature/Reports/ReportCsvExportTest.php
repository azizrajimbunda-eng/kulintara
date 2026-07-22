<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

function csv_fundCluster(string $code = '01', string $name = 'Regular Agency Fund'): FundCluster
{
    return FundCluster::create(['code' => $code, 'name' => $name, 'is_active' => true]);
}

function csv_account(string $code, array $overrides = []): Account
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
 * @param  list<array{account_id: int, debit?: string, credit?: string}>  $lines
 */
function csv_jev(FundCluster $fundCluster, User $user, array $lines, string $date): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('%s-2026-07-7%03d', $fundCluster->code, $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => $date,
        'particulars' => 'CSV export test entry',
        'journal_type' => 'GJ',
        'status' => 'posted',
        'prepared_by' => $user->id,
        'posted_by' => $user->id,
        'posted_at' => now(),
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

/**
 * Drain a streamed response and strip the UTF-8 byte order mark.
 */
function csv_body(Response $response): string
{
    ob_start();
    $response->sendContent();

    return str_replace("\xEF\xBB\xBF", '', (string) ob_get_clean());
}

it('redirects guests away from the csv exports', function () {
    $this->get('/reports/trial-balance/csv')->assertRedirect('/login');
    $this->get('/reports/general-ledger/csv')->assertRedirect('/login');
    $this->get('/reports/journals/csv')->assertRedirect('/login');
});

it('exports the trial balance as csv with a totals row', function () {
    $user = User::factory()->create();
    $fundCluster = csv_fundCluster();
    $cash = csv_account('10101010');
    $income = csv_account('40202010', ['account_group' => 'revenue', 'normal_balance' => 'credit']);

    csv_jev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ], '2026-07-10');

    $response = $this->actingAs($user)->get(
        "/reports/trial-balance/csv?fund_cluster_id={$fundCluster->id}&year=2026&month=7"
    );

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $body = csv_body($response->baseResponse);

    // fputcsv quotes any field containing a space, so the header arrives as
    // "Account Code","Account Title",Debit,Credit — valid CSV either way.
    expect($body)
        ->toContain('"Account Code","Account Title",Debit,Credit')
        ->toContain('10101010')
        ->toContain('1500.00')
        ->toContain('TOTAL');
});

it('exports the general ledger as csv with beginning and ending balances', function () {
    $user = User::factory()->create();
    $fundCluster = csv_fundCluster();
    $cash = csv_account('10101010');
    $income = csv_account('40202010', ['account_group' => 'revenue', 'normal_balance' => 'credit']);

    csv_jev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '900.00'],
        ['account_id' => $income->id, 'credit' => '900.00'],
    ], '2026-07-15');

    $response = $this->actingAs($user)->get(
        "/reports/general-ledger/csv?account_id={$cash->id}&fund_cluster_id={$fundCluster->id}&date_from=2026-07-01&date_to=2026-07-31"
    );

    $response->assertOk();

    $body = csv_body($response->baseResponse);

    expect($body)
        ->toContain('Date,"JEV No.",Particulars,Debit,Credit,Balance')
        ->toContain('Beginning balance')
        ->toContain('900.00')
        ->toContain('Ending balance');
});

it('exports a journal as csv with one row per line', function () {
    $user = User::factory()->create();
    $fundCluster = csv_fundCluster();
    $cash = csv_account('10101010');
    $income = csv_account('40202010', ['account_group' => 'revenue', 'normal_balance' => 'credit']);

    csv_jev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '250.00'],
        ['account_id' => $income->id, 'credit' => '250.00'],
    ], '2026-07-20');

    $response = $this->actingAs($user)->get(
        "/reports/journals/csv?journal_type=GJ&fund_cluster_id={$fundCluster->id}&year=2026&month=7"
    );

    $response->assertOk();

    $body = csv_body($response->baseResponse);

    // Both sides of the entry become their own row, plus header and total.
    expect($body)
        ->toContain('10101010')
        ->toContain('40202010')
        ->toContain('250.00')
        ->toContain('TOTAL');

    expect(substr_count(trim($body), "\n"))->toBe(3);
});

it('quotes separators so a particulars field containing a comma stays one column', function () {
    $user = User::factory()->create();
    $fundCluster = csv_fundCluster();
    $cash = csv_account('10101010');
    $income = csv_account('40202010', ['account_group' => 'revenue', 'normal_balance' => 'credit']);

    $jev = csv_jev($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '10.00'],
        ['account_id' => $income->id, 'credit' => '10.00'],
    ], '2026-07-21');

    $jev->update(['particulars' => 'Supplies, equipment, and freight']);

    $response = $this->actingAs($user)->get(
        "/reports/journals/csv?journal_type=GJ&fund_cluster_id={$fundCluster->id}&year=2026&month=7"
    );

    $body = csv_body($response->baseResponse);

    expect($body)->toContain('"Supplies, equipment, and freight"');
});
