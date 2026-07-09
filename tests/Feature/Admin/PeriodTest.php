<?php

use App\Models\AccountingPeriod;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function period_admin(): User
{
    return User::factory()->role('admin')->create();
}

it('lists periods ordered by year desc then month', function () {
    $admin = period_admin();
    AccountingPeriod::create(['year' => 2025, 'month' => 12, 'status' => 'closed']);
    AccountingPeriod::create(['year' => 2026, 'month' => 2, 'status' => 'open']);
    AccountingPeriod::create(['year' => 2026, 'month' => 1, 'status' => 'closed']);

    $this->actingAs($admin)
        ->get('/admin/periods')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Periods')
            ->has('periods', 3)
            ->where('periods.0.year', 2026)
            ->where('periods.0.month', 1)
            ->where('periods.1.year', 2026)
            ->where('periods.1.month', 2)
            ->where('periods.2.year', 2025)
            ->where('periods.2.month', 12)
        );
});

it('creates a missing period as open, then flips it closed and open again', function () {
    $admin = period_admin();

    // First toggle: row does not exist yet -> created open.
    $this->actingAs($admin)
        ->post('/admin/periods', ['year' => 2026, 'month' => 7])
        ->assertRedirect('/admin/periods')
        ->assertSessionHas('success');

    $period = AccountingPeriod::where('year', 2026)->where('month', 7)->first();
    expect($period)->not->toBeNull()
        ->and($period->status)->toBe('open');

    // Second toggle: open -> closed.
    $this->actingAs($admin)->post('/admin/periods', ['year' => 2026, 'month' => 7]);
    expect($period->refresh()->status)->toBe('closed');

    // Third toggle: closed -> open.
    $this->actingAs($admin)->post('/admin/periods', ['year' => 2026, 'month' => 7]);
    expect($period->refresh()->status)->toBe('open');

    expect(AccountingPeriod::where('year', 2026)->where('month', 7)->count())->toBe(1);
});

it('validates the toggle payload', function () {
    $admin = period_admin();

    $this->actingAs($admin)
        ->post('/admin/periods', ['year' => 2026, 'month' => 13])
        ->assertSessionHasErrors('month');

    $this->actingAs($admin)
        ->post('/admin/periods', ['year' => 1999, 'month' => 1])
        ->assertSessionHasErrors('year');

    expect(AccountingPeriod::count())->toBe(0);
});

it('forbids non-admins from toggling periods', function () {
    $cashier = User::factory()->role('cashier')->create();

    $this->actingAs($cashier)
        ->post('/admin/periods', ['year' => 2026, 'month' => 7])
        ->assertForbidden();

    expect(AccountingPeriod::count())->toBe(0);
});
