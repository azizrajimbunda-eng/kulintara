<?php

use App\Models\User;

it('forbids an accountant from the admin users page', function () {
    $accountant = User::factory()->role('accountant')->create();

    $this->actingAs($accountant)->get('/admin/users')->assertForbidden();
});

it('forbids an accountant from the agency profile page', function () {
    $accountant = User::factory()->role('accountant')->create();

    $this->actingAs($accountant)->get('/admin/agency')->assertForbidden();
});

it('forbids other non-admin roles from admin pages', function (string $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->actingAs($user)->get('/admin/accounts')->assertForbidden();
    $this->actingAs($user)->get('/admin/periods')->assertForbidden();
})->with(['cashier', 'budget_officer', 'viewer']);

it('redirects guests to the login page', function () {
    $this->get('/admin/users')->assertRedirect('/login');
    $this->get('/admin/agency')->assertRedirect('/login');
});

it('allows an admin into every admin page', function () {
    $admin = User::factory()->role('admin')->create();

    $this->actingAs($admin)->get('/admin/agency')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/users/create')->assertOk();
    $this->actingAs($admin)->get('/admin/accounts')->assertOk();
    $this->actingAs($admin)->get('/admin/accounts/create')->assertOk();
    $this->actingAs($admin)->get('/admin/bank-accounts')->assertOk();
    $this->actingAs($admin)->get('/admin/bank-accounts/create')->assertOk();
    $this->actingAs($admin)->get('/admin/payees')->assertOk();
    $this->actingAs($admin)->get('/admin/payees/create')->assertOk();
    $this->actingAs($admin)->get('/admin/periods')->assertOk();
});
