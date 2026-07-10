<?php

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\FundCluster;
use App\Models\JournalEntryLine;
use App\Models\JournalEntryVoucher;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function jev_fundCluster(string $code = '01'): FundCluster
{
    return FundCluster::create(['code' => $code, 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

function jev_accountant(): User
{
    return User::factory()->create(['role' => 'accountant']);
}

function jev_account(string $code, array $overrides = []): Account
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

function jev_incomeAccount(string $code = '40202010'): Account
{
    return jev_account($code, ['account_group' => 'income', 'normal_balance' => 'credit']);
}

function jev_period(int $year, int $month, string $status = 'open'): AccountingPeriod
{
    return AccountingPeriod::create(['year' => $year, 'month' => $month, 'status' => $status]);
}

/**
 * Create a draft JEV directly through the models (bypassing the endpoint).
 *
 * @param  list<array{account_id: int, debit?: string, credit?: string}>  $lines
 */
function jev_draft(FundCluster $fundCluster, User $user, array $lines, ?string $date = null): JournalEntryVoucher
{
    static $counter = 0;
    $counter++;

    $jev = JournalEntryVoucher::create([
        'jev_no' => sprintf('01-2026-07-8%03d', $counter),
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

/**
 * A valid, balanced store payload for POST /gl/jevs.
 */
function jev_payload(FundCluster $fundCluster, Account $debitAccount, Account $creditAccount, string $amount = '1500.00'): array
{
    return [
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-03',
        'journal_type' => 'GJ',
        'particulars' => 'Collection of service income',
        'lines' => [
            ['account_id' => $debitAccount->id, 'debit' => $amount, 'credit' => '', 'particulars' => 'Cash received'],
            ['account_id' => $creditAccount->id, 'debit' => '', 'credit' => $amount, 'particulars' => null],
        ],
    ];
}

it('renders the jev index for an accountant', function () {
    $user = jev_accountant();
    jev_fundCluster();

    $this->actingAs($user)
        ->get('/gl/jevs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gl/jevs/Index')
            ->has('jevs.data')
            ->has('fundClusters'));
});

it('renders the jev create page with only active postable accounts', function () {
    $user = jev_accountant();
    jev_fundCluster();
    jev_account('10101010');
    jev_account('19999999', ['is_postable' => false]);
    jev_account('18888888', ['is_active' => false]);

    $this->actingAs($user)
        ->get('/gl/jevs/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gl/jevs/Create')
            ->has('accounts', 1)
            ->where('accounts.0.code', '10101010'));
});

it('forbids non-accounting roles from the gl module', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get('/gl/jevs')->assertForbidden();
})->with(['viewer', 'cashier', 'budget_officer']);

it('lets an accountant create a balanced draft jev with a generated jev_no', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $response = $this->actingAs($user)->post('/gl/jevs', jev_payload($fundCluster, $cash, $income));

    $jev = JournalEntryVoucher::first();

    expect($jev)->not->toBeNull()
        ->and($jev->jev_no)->toBe('01-2026-07-0001')
        ->and($jev->status)->toBe('draft')
        ->and($jev->prepared_by)->toBe($user->id)
        ->and($jev->journal_type)->toBe('GJ')
        ->and($jev->date->toDateString())->toBe('2026-07-03')
        ->and($jev->lines)->toHaveCount(2);

    $response->assertRedirect("/gl/jevs/{$jev->id}");

    $lines = $jev->lines()->orderBy('line_no')->get();

    expect($lines[0]->line_no)->toBe(1)
        ->and((string) $lines[0]->debit)->toBe('1500.00')
        ->and((string) $lines[0]->credit)->toBe('0.00')
        ->and($lines[0]->particulars)->toBe('Cash received')
        ->and($lines[1]->line_no)->toBe(2)
        ->and((string) $lines[1]->debit)->toBe('0.00')
        ->and((string) $lines[1]->credit)->toBe('1500.00');
});

it('increments the jev sequence per fund cluster and month', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $this->actingAs($user)->post('/gl/jevs', jev_payload($fundCluster, $cash, $income));
    $this->actingAs($user)->post('/gl/jevs', jev_payload($fundCluster, $cash, $income, '250.00'));

    expect(JournalEntryVoucher::orderBy('id')->pluck('jev_no')->all())
        ->toBe(['01-2026-07-0001', '01-2026-07-0002']);
});

it('rejects an unbalanced jev on store', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $payload = jev_payload($fundCluster, $cash, $income);
    $payload['lines'][1]['credit'] = '1000.00';

    $this->actingAs($user)
        ->from('/gl/jevs/create')
        ->post('/gl/jevs', $payload)
        ->assertRedirect('/gl/jevs/create')
        ->assertSessionHasErrors('lines');

    expect(JournalEntryVoucher::count())->toBe(0);
});

it('rejects a line carrying both a debit and a credit on store', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $payload = jev_payload($fundCluster, $cash, $income);
    $payload['lines'][0]['credit'] = '1500.00';

    $this->actingAs($user)
        ->post('/gl/jevs', $payload)
        ->assertSessionHasErrors('lines.0');

    expect(JournalEntryVoucher::count())->toBe(0);
});

it('rejects a jev with fewer than two lines', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');

    $payload = [
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-03',
        'journal_type' => 'GJ',
        'particulars' => 'One-sided entry',
        'lines' => [
            ['account_id' => $cash->id, 'debit' => '100.00', 'credit' => ''],
        ],
    ];

    $this->actingAs($user)
        ->post('/gl/jevs', $payload)
        ->assertSessionHasErrors('lines');

    expect(JournalEntryVoucher::count())->toBe(0);
});

it('rejects lines on inactive or non-postable accounts on store', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $inactive = jev_account('10101010', ['is_active' => false]);
    $income = jev_incomeAccount();

    $this->actingAs($user)
        ->post('/gl/jevs', jev_payload($fundCluster, $inactive, $income))
        ->assertSessionHasErrors('lines.0.account_id');

    expect(JournalEntryVoucher::count())->toBe(0);
});

it('posts a draft jev in an open period', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ]);

    $this->actingAs($user)
        ->post("/gl/jevs/{$jev->id}/post")
        ->assertRedirect("/gl/jevs/{$jev->id}");

    $jev->refresh();

    expect($jev->status)->toBe('posted')
        ->and($jev->posted_by)->toBe($user->id)
        ->and($jev->posted_at)->not->toBeNull();
});

it('refuses to post into a closed accounting period', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(2026, 5, 'closed');

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ], '2026-05-15');

    $this->actingAs($user)
        ->from("/gl/jevs/{$jev->id}")
        ->post("/gl/jevs/{$jev->id}/post")
        ->assertRedirect("/gl/jevs/{$jev->id}")
        ->assertSessionHasErrors('post');

    expect($jev->refresh()->status)->toBe('draft');
});

it('reverses a posted jev into a mirror entry while the original stays posted', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '2500.00'],
        ['account_id' => $income->id, 'credit' => '2500.00'],
    ]);

    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");

    $response = $this->actingAs($user)->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'Encoding error']);

    $reversal = JournalEntryVoucher::firstWhere('reversal_of_id', $jev->id);

    // Mirror-only reversal: both entries stay posted so the pair nets to
    // zero in every posted-only report and the audit trail is preserved.
    expect($reversal)->not->toBeNull()
        ->and($jev->refresh()->status)->toBe('posted')
        ->and($reversal->status)->toBe('posted')
        ->and($reversal->journal_type)->toBe('GJ')
        ->and($reversal->particulars)->toBe("Reversal of {$jev->jev_no}: Encoding error");

    $response->assertRedirect("/gl/jevs/{$reversal->id}");

    $lines = $reversal->lines->keyBy('account_id');

    expect((string) $lines[$cash->id]->credit)->toBe('2500.00')
        ->and((string) $lines[$cash->id]->debit)->toBe('0.00')
        ->and((string) $lines[$income->id]->debit)->toBe('2500.00')
        ->and((string) $lines[$income->id]->credit)->toBe('0.00');
});

it('nets reversed entries to zero on the trial balance', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '2500.00'],
        ['account_id' => $income->id, 'credit' => '2500.00'],
    ]);

    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");
    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'Encoding error']);

    $postedTotals = \App\Models\JournalEntryLine::query()
        ->whereHas('journalEntryVoucher', fn ($query) => $query->where('status', 'posted'))
        ->where('account_id', $cash->id)
        ->get();

    $net = '0.00';
    foreach ($postedTotals as $line) {
        $net = bcadd($net, bcsub((string) $line->debit, (string) $line->credit, 2), 2);
    }

    expect($net)->toBe('0.00');
});

it('refuses to reverse a jev twice', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");
    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'First']);

    $this->actingAs($user)
        ->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'Second'])
        ->assertSessionHasErrors('reverse');

    expect(JournalEntryVoucher::where('reversal_of_id', $jev->id)->count())->toBe(1);
});

it('refuses to reverse a jev that documents a source transaction', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);
    $jev->forceFill(['reference_type' => 'disbursement_voucher', 'reference_id' => 1])->save();

    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");

    $this->actingAs($user)
        ->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'Nope'])
        ->assertSessionHasErrors('reverse');

    expect(JournalEntryVoucher::where('reversal_of_id', $jev->id)->exists())->toBeFalse();
});

it('requires a reason to reverse a jev', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);
    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");

    $this->actingAs($user)
        ->post("/gl/jevs/{$jev->id}/reverse", [])
        ->assertSessionHasErrors('reason');

    expect($jev->refresh()->status)->toBe('posted')
        ->and(JournalEntryVoucher::where('reversal_of_id', $jev->id)->exists())->toBeFalse();
});

it('surfaces a validation error when reversing a jev that is not posted', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $this->actingAs($user)
        ->post("/gl/jevs/{$jev->id}/reverse", ['reason' => 'Nope'])
        ->assertSessionHasErrors('reverse');

    expect($jev->refresh()->status)->toBe('draft');
});

it('blocks editing, updating and deleting a non-draft jev', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);
    $this->actingAs($user)->post("/gl/jevs/{$jev->id}/post");

    $this->actingAs($user)->get("/gl/jevs/{$jev->id}/edit")->assertForbidden();

    $this->actingAs($user)
        ->put("/gl/jevs/{$jev->id}", jev_payload($fundCluster, $cash, $income))
        ->assertForbidden();

    $this->actingAs($user)->delete("/gl/jevs/{$jev->id}")->assertForbidden();

    expect($jev->refresh()->status)->toBe('posted');
});

it('updates a draft jev by replacing its lines while keeping the jev_no', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    $otherIncome = jev_incomeAccount('40202020');

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);
    $originalJevNo = $jev->jev_no;
    $originalLineIds = $jev->lines()->pluck('id')->all();

    $payload = [
        'fund_cluster_id' => $fundCluster->id,
        'date' => '2026-07-10',
        'journal_type' => 'CRJ',
        'particulars' => 'Updated particulars',
        'lines' => [
            ['account_id' => $cash->id, 'debit' => '300.00', 'credit' => '', 'particulars' => 'Cash'],
            ['account_id' => $income->id, 'debit' => '', 'credit' => '120.00', 'particulars' => null],
            ['account_id' => $otherIncome->id, 'debit' => '', 'credit' => '180.00', 'particulars' => null],
        ],
    ];

    $this->actingAs($user)
        ->put("/gl/jevs/{$jev->id}", $payload)
        ->assertRedirect("/gl/jevs/{$jev->id}");

    $jev->refresh();

    expect($jev->jev_no)->toBe($originalJevNo)
        ->and($jev->journal_type)->toBe('CRJ')
        ->and($jev->date->toDateString())->toBe('2026-07-10')
        ->and($jev->particulars)->toBe('Updated particulars')
        ->and($jev->lines)->toHaveCount(3)
        ->and(JournalEntryLine::whereIn('id', $originalLineIds)->count())->toBe(0)
        ->and($jev->lines->pluck('line_no')->all())->toBe([1, 2, 3]);
});

it('ignores an attempt to change the fund cluster when updating a draft jev', function () {
    $fundCluster = jev_fundCluster();
    $otherFundCluster = jev_fundCluster('02');
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $payload = jev_payload($otherFundCluster, $cash, $income);

    $this->actingAs($user)
        ->put("/gl/jevs/{$jev->id}", $payload)
        ->assertRedirect("/gl/jevs/{$jev->id}");

    expect($jev->refresh()->fund_cluster_id)->toBe($fundCluster->id);
});

it('deletes a draft jev together with its lines', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $this->actingAs($user)
        ->delete("/gl/jevs/{$jev->id}")
        ->assertRedirect('/gl/jevs');

    expect(JournalEntryVoucher::find($jev->id))->toBeNull()
        ->and(JournalEntryLine::where('journal_entry_voucher_id', $jev->id)->count())->toBe(0);
});

it('filters the index by status and search', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();
    jev_period(now()->year, now()->month);

    $draft = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '100.00'],
        ['account_id' => $income->id, 'credit' => '100.00'],
    ]);

    $posted = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '200.00'],
        ['account_id' => $income->id, 'credit' => '200.00'],
    ]);
    $this->actingAs($user)->post("/gl/jevs/{$posted->id}/post");

    $this->actingAs($user)
        ->get('/gl/jevs?status=draft')
        ->assertInertia(fn (Assert $page) => $page
            ->component('gl/jevs/Index')
            ->has('jevs.data', 1)
            ->where('jevs.data.0.jev_no', $draft->jev_no));

    $this->actingAs($user)
        ->get('/gl/jevs?search='.$posted->jev_no)
        ->assertInertia(fn (Assert $page) => $page
            ->component('gl/jevs/Index')
            ->has('jevs.data', 1)
            ->where('jevs.data.0.jev_no', $posted->jev_no));
});

it('renders the printable jev even without an agency profile', function () {
    $fundCluster = jev_fundCluster();
    $user = jev_accountant();
    $cash = jev_account('10101010');
    $income = jev_incomeAccount();

    $jev = jev_draft($fundCluster, $user, [
        ['account_id' => $cash->id, 'debit' => '1500.00'],
        ['account_id' => $income->id, 'credit' => '1500.00'],
    ]);

    $this->actingAs($user)
        ->get("/gl/jevs/{$jev->id}/print")
        ->assertOk()
        ->assertSee($jev->jev_no)
        ->assertSee('Journal Entry Voucher')
        ->assertSee('1,500.00');
});
