<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

function um_admin(): User
{
    return User::factory()->role('admin')->create();
}

it('lists users with search and role filters', function () {
    $admin = um_admin();
    User::factory()->role('accountant')->create(['name' => 'Aisha Accountant']);
    User::factory()->role('cashier')->create(['name' => 'Carlos Cashier']);

    $this->actingAs($admin)
        ->get('/admin/users?search=Aisha')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Aisha Accountant')
        );

    $this->actingAs($admin)
        ->get('/admin/users?role=cashier')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.name', 'Carlos Cashier')
        );
});

it('creates a user with a role', function () {
    $admin = um_admin();

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Juan dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'secret-password-1',
            'role' => 'accountant',
        ])
        ->assertRedirect('/admin/users');

    $user = User::where('email', 'juan@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('accountant')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secret-password-1', $user->password))->toBeTrue();
});

it('rejects an invalid role on create', function () {
    $admin = um_admin();

    $this->actingAs($admin)
        ->from('/admin/users/create')
        ->post('/admin/users', [
            'name' => 'Juan dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'secret-password-1',
            'role' => 'superuser',
        ])
        ->assertSessionHasErrors('role');

    expect(User::where('email', 'juan@example.com')->exists())->toBeFalse();
});

it('updates a user and can change the role without touching the password', function () {
    $admin = um_admin();
    $user = User::factory()->role('viewer')->create();
    $originalPassword = $user->password;

    $this->actingAs($admin)
        ->put("/admin/users/{$user->id}", [
            'name' => 'Renamed User',
            'email' => $user->email,
            'role' => 'budget_officer',
            'password' => '',
        ])
        ->assertRedirect('/admin/users');

    $user->refresh();

    expect($user->name)->toBe('Renamed User')
        ->and($user->role)->toBe('budget_officer')
        ->and($user->password)->toBe($originalPassword);
});

it('resets the password when one is provided on update', function () {
    $admin = um_admin();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'password' => 'brand-new-password',
        ])
        ->assertRedirect('/admin/users');

    expect(Hash::check('brand-new-password', $user->refresh()->password))->toBeTrue();
});

it('soft deletes a user on destroy', function () {
    $admin = um_admin();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->delete("/admin/users/{$user->id}")
        ->assertRedirect('/admin/users');

    $this->assertSoftDeleted('users', ['id' => $user->id]);

    expect(User::find($user->id))->toBeNull()
        ->and(User::withTrashed()->find($user->id)->trashed())->toBeTrue();
});

it('blocks deleting your own account', function () {
    $admin = um_admin();

    $this->actingAs($admin)
        ->delete("/admin/users/{$admin->id}")
        ->assertForbidden();

    expect(User::find($admin->id))->not->toBeNull();
});

it('prevents a soft-deleted user from logging in', function () {
    $user = User::factory()->create();
    $user->delete();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
});

it('excludes soft-deleted users from the index', function () {
    $admin = um_admin();
    $trashed = User::factory()->create(['name' => 'Ghost User']);
    $trashed->delete();

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
});
