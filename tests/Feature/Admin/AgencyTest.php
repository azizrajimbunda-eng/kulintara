<?php

use App\Models\AgencyProfile;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('creates the single agency profile row on first visit', function () {
    $admin = User::factory()->role('admin')->create();

    expect(AgencyProfile::count())->toBe(0);

    $this->actingAs($admin)
        ->get('/admin/agency')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Agency')
            ->has('agency')
        );

    expect(AgencyProfile::count())->toBe(1)
        ->and(AgencyProfile::first()->id)->toBe(1);
});

it('reuses the existing agency profile row', function () {
    $admin = User::factory()->role('admin')->create();
    AgencyProfile::create(['agency_name' => 'Ministry of Finance — BARMM']);

    $this->actingAs($admin)
        ->get('/admin/agency')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('agency.agency_name', 'Ministry of Finance — BARMM')
        );

    expect(AgencyProfile::count())->toBe(1);
});

it('updates the agency profile and persists it', function () {
    $admin = User::factory()->role('admin')->create();

    $this->actingAs($admin)
        ->put('/admin/agency', [
            'agency_name' => 'Ministry of Finance, Budget and Management — BARMM',
            'agency_code' => 'MFBM',
            'address' => 'Bangsamoro Government Center, Cotabato City',
            'head_of_agency' => 'Hon. Example Minister',
            'head_position' => 'Minister',
            'chief_accountant' => 'Jane Accountant, CPA',
        ])
        ->assertRedirect('/admin/agency');

    $this->assertDatabaseHas('agency_profiles', [
        'id' => 1,
        'agency_name' => 'Ministry of Finance, Budget and Management — BARMM',
        'agency_code' => 'MFBM',
        'head_of_agency' => 'Hon. Example Minister',
        'head_position' => 'Minister',
        'chief_accountant' => 'Jane Accountant, CPA',
    ]);
});

it('requires an agency name', function () {
    $admin = User::factory()->role('admin')->create();

    $this->actingAs($admin)
        ->put('/admin/agency', ['agency_name' => ''])
        ->assertSessionHasErrors('agency_name');
});
