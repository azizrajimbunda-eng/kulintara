<?php

use App\Models\Account;
use App\Models\FundCluster;
use App\Models\ObligationRequest;
use App\Models\Payee;
use App\Models\User;

function ors_fundCluster(): FundCluster
{
    return FundCluster::create(['code' => '01', 'name' => 'Regular Agency Fund', 'is_active' => true]);
}

function ors_expenseAccount(array $overrides = []): Account
{
    static $counter = 0;
    $counter++;

    return Account::create(array_merge([
        'code' => sprintf('5%07d', $counter),
        'title' => "Expense Account {$counter}",
        'account_group' => 'expense',
        'normal_balance' => 'debit',
        'is_contra' => false,
        'is_postable' => true,
        'is_active' => true,
    ], $overrides));
}

function ors_payee(array $overrides = []): Payee
{
    static $counter = 0;
    $counter++;

    return Payee::create(array_merge([
        'name' => "Payee {$counter}",
        'tin' => null,
        'address' => 'Cotabato City',
        'type' => 'supplier',
        'is_active' => true,
    ], $overrides));
}

/**
 * Create a persisted ORS with two lines directly through the models.
 */
function ors_make(User $user, FundCluster $fundCluster, string $status = 'draft'): ObligationRequest
{
    static $counter = 0;
    $counter++;

    $payee = ors_payee();
    $accountA = ors_expenseAccount();
    $accountB = ors_expenseAccount();

    $ors = ObligationRequest::create([
        'ors_no' => sprintf('%s-%s-9%04d', $fundCluster->code, now()->format('Y'), $counter),
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payee_id' => $payee->id,
        'office' => 'Finance Division',
        'address' => 'Cotabato City',
        'particulars' => 'Test obligation',
        'status' => $status,
        'total_amount' => '300.75',
        'requested_by' => $user->id,
    ]);

    $ors->lines()->create(['account_id' => $accountA->id, 'amount' => '100.50', 'line_no' => 1]);
    $ors->lines()->create(['account_id' => $accountB->id, 'amount' => '200.25', 'line_no' => 2]);

    return $ors;
}

/**
 * @return array<string, mixed> valid store payload with two lines totalling 300.75
 */
function ors_payload(FundCluster $fundCluster): array
{
    $payee = ors_payee();

    return [
        'fund_cluster_id' => $fundCluster->id,
        'date' => now()->toDateString(),
        'payee_id' => $payee->id,
        'office' => 'Finance Division',
        'address' => 'Cotabato City',
        'particulars' => 'Purchase of office supplies',
        'lines' => [
            ['account_id' => ors_expenseAccount()->id, 'amount' => '100.50'],
            ['account_id' => ors_expenseAccount()->id, 'amount' => '200.25'],
        ],
    ];
}

it('lets a budget officer create a draft ors with a formatted number and computed total', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();

    $response = $this->actingAs($user)->post('/disbursements/ors', ors_payload($fundCluster));

    $ors = ObligationRequest::firstOrFail();

    $response->assertRedirect("/disbursements/ors/{$ors->id}");

    expect($ors->ors_no)->toBe('01-'.now()->format('Y').'-00001')
        ->and($ors->status)->toBe('draft')
        ->and($ors->requested_by)->toBe($user->id)
        ->and((string) $ors->total_amount)->toBe('300.75')
        ->and($ors->lines)->toHaveCount(2)
        ->and($ors->lines->pluck('line_no')->all())->toBe([1, 2]);
});

it('increments the ors serial within the same fund cluster and year', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();

    $this->actingAs($user)->post('/disbursements/ors', ors_payload($fundCluster));
    $this->actingAs($user)->post('/disbursements/ors', ors_payload($fundCluster));

    expect(ObligationRequest::orderBy('id')->pluck('ors_no')->all())->toBe([
        '01-'.now()->format('Y').'-00001',
        '01-'.now()->format('Y').'-00002',
    ]);
});

it('rejects lines with non-positive amounts and inactive or non-postable accounts', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();

    $payload = ors_payload($fundCluster);
    $payload['lines'] = [
        ['account_id' => ors_expenseAccount()->id, 'amount' => '0'],
        ['account_id' => ors_expenseAccount(['is_active' => false])->id, 'amount' => '50.00'],
        ['account_id' => ors_expenseAccount(['is_postable' => false])->id, 'amount' => '50.00'],
    ];

    $response = $this->actingAs($user)->post('/disbursements/ors', $payload);

    $response->assertSessionHasErrors(['lines.0.amount', 'lines.1.account_id', 'lines.2.account_id']);
    expect(ObligationRequest::count())->toBe(0);
});

it('rejects an inactive payee', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();

    $payload = ors_payload($fundCluster);
    $payload['payee_id'] = ors_payee(['is_active' => false])->id;

    $this->actingAs($user)
        ->post('/disbursements/ors', $payload)
        ->assertSessionHasErrors('payee_id');
});

it('obligates a draft ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster());

    $response = $this->actingAs($user)->post("/disbursements/ors/{$ors->id}/obligate");

    $response->assertRedirect("/disbursements/ors/{$ors->id}");
    expect($ors->refresh()->status)->toBe('obligated');
});

it('refuses to obligate an ors that is not a draft', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'obligated');

    $this->actingAs($user)
        ->post("/disbursements/ors/{$ors->id}/obligate")
        ->assertForbidden();

    expect($ors->refresh()->status)->toBe('obligated');
});

it('cancels a draft ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster());

    $this->actingAs($user)->post("/disbursements/ors/{$ors->id}/cancel");

    expect($ors->refresh()->status)->toBe('cancelled');
});

it('cancels an obligated ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'obligated');

    $this->actingAs($user)->post("/disbursements/ors/{$ors->id}/cancel");

    expect($ors->refresh()->status)->toBe('cancelled');
});

it('refuses to cancel an already cancelled ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'cancelled');

    $this->actingAs($user)
        ->post("/disbursements/ors/{$ors->id}/cancel")
        ->assertForbidden();
});

it('refuses to cancel an ors with non-cancelled dvs charged against it', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'obligated');

    $ors->disbursementVouchers()->create([
        'dv_no' => '01-2026-07-9901',
        'fund_cluster_id' => $ors->fund_cluster_id,
        'date' => now()->toDateString(),
        'payee_id' => $ors->payee_id,
        'particulars' => 'Charged against the ORS',
        'mode_of_payment' => 'check',
        'gross_amount' => '100.00',
        'total_deductions' => '0.00',
        'net_amount' => '100.00',
        'status' => 'paid',
    ]);

    $this->actingAs($user)
        ->post("/disbursements/ors/{$ors->id}/cancel")
        ->assertSessionHasErrors('cancel');

    expect($ors->refresh()->status)->toBe('obligated');
});

it('updates a draft ors, replacing its lines and recomputing the total', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();
    $ors = ors_make($user, $fundCluster);

    $newAccount = ors_expenseAccount();
    $payload = ors_payload($fundCluster);
    $payload['particulars'] = 'Revised particulars';
    $payload['lines'] = [
        ['account_id' => $newAccount->id, 'amount' => '999.99'],
    ];

    $response = $this->actingAs($user)->put("/disbursements/ors/{$ors->id}", $payload);

    $response->assertRedirect("/disbursements/ors/{$ors->id}");

    $ors->refresh()->load('lines');

    expect($ors->particulars)->toBe('Revised particulars')
        ->and((string) $ors->total_amount)->toBe('999.99')
        ->and($ors->lines)->toHaveCount(1)
        ->and($ors->lines->first()->account_id)->toBe($newAccount->id)
        ->and($ors->lines->first()->line_no)->toBe(1);
});

it('ignores an attempt to change the fund cluster when updating a draft ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();
    $otherFundCluster = FundCluster::create(['code' => '02', 'name' => 'Special Trust Fund', 'is_active' => true]);
    $ors = ors_make($user, $fundCluster);

    $payload = ors_payload($otherFundCluster);

    $this->actingAs($user)
        ->put("/disbursements/ors/{$ors->id}", $payload)
        ->assertRedirect("/disbursements/ors/{$ors->id}");

    expect($ors->refresh()->fund_cluster_id)->toBe($fundCluster->id);
});

it('forbids editing an ors that is not a draft', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();
    $ors = ors_make($user, $fundCluster, 'obligated');

    $this->actingAs($user)
        ->get("/disbursements/ors/{$ors->id}/edit")
        ->assertForbidden();

    $this->actingAs($user)
        ->put("/disbursements/ors/{$ors->id}", ors_payload($fundCluster))
        ->assertForbidden();
});

it('deletes a draft ors together with its lines', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster());

    $this->actingAs($user)
        ->delete("/disbursements/ors/{$ors->id}")
        ->assertRedirect('/disbursements/ors');

    $this->assertDatabaseMissing('obligation_requests', ['id' => $ors->id]);
    $this->assertDatabaseMissing('obligation_request_lines', ['obligation_request_id' => $ors->id]);
});

it('forbids deleting an ors that is not a draft', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'obligated');

    $this->actingAs($user)
        ->delete("/disbursements/ors/{$ors->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('obligation_requests', ['id' => $ors->id]);
});

it('forbids viewers from the ors module', function () {
    $viewer = User::factory()->role('viewer')->create();

    $this->actingAs($viewer)->get('/disbursements/ors')->assertForbidden();
});

it('allows accountants and admins into the ors index', function () {
    $accountant = User::factory()->role('accountant')->create();
    $admin = User::factory()->role('admin')->create();

    $this->actingAs($accountant)->get('/disbursements/ors')->assertOk();
    $this->actingAs($admin)->get('/disbursements/ors')->assertOk();
});

it('renders the printable ors', function () {
    $user = User::factory()->role('budget_officer')->create();
    $ors = ors_make($user, ors_fundCluster(), 'obligated');

    $response = $this->actingAs($user)->get("/disbursements/ors/{$ors->id}/print");

    $response->assertOk()
        ->assertSee($ors->ors_no)
        ->assertSee('Obligation Request and Status')
        ->assertSee('window.print()', false);
});

it('filters the index by status and search term', function () {
    $user = User::factory()->role('budget_officer')->create();
    $fundCluster = ors_fundCluster();
    $draft = ors_make($user, $fundCluster);
    $obligated = ors_make($user, $fundCluster, 'obligated');

    $response = $this->actingAs($user)->get('/disbursements/ors?status=obligated');

    $response->assertOk()
        ->assertSee($obligated->ors_no)
        ->assertDontSee($draft->ors_no);

    $this->actingAs($user)
        ->get('/disbursements/ors?search='.$draft->ors_no)
        ->assertSee($draft->ors_no)
        ->assertDontSee($obligated->ors_no);
});
