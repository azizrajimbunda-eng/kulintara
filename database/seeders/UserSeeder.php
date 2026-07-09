<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed one demo user per role. All passwords are "password".
     */
    public function run(): void
    {
        $users = [
            ['name' => 'System Administrator', 'email' => 'admin@barmm.gov.ph', 'role' => 'admin'],
            ['name' => 'Agency Accountant', 'email' => 'accountant@barmm.gov.ph', 'role' => 'accountant'],
            ['name' => 'Agency Cashier', 'email' => 'cashier@barmm.gov.ph', 'role' => 'cashier'],
            ['name' => 'Budget Officer', 'email' => 'budget@barmm.gov.ph', 'role' => 'budget_officer'],
            ['name' => 'Report Viewer', 'email' => 'viewer@barmm.gov.ph', 'role' => 'viewer'],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
