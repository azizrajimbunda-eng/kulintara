<?php

namespace Database\Seeders;

use App\Models\AgencyProfile;
use Illuminate\Database\Seeder;

class AgencyProfileSeeder extends Seeder
{
    /**
     * Seed the single agency profile row (id = 1) with placeholder values.
     * Update via Admin > Agency Profile after deployment.
     */
    public function run(): void
    {
        AgencyProfile::updateOrCreate(
            ['id' => 1],
            [
                'agency_name' => 'Ministry of Finance, and Budget and Management — BARMM',
                'agency_code' => 'MFBM',
                'address' => 'Bangsamoro Government Center, Rosary Heights VII, Cotabato City, BARMM',
                'head_of_agency' => 'Hon. Juan A. Dela Cruz',
                'head_position' => 'Minister',
                'chief_accountant' => 'Maria B. Santos, CPA',
                'logo_path' => null,
            ],
        );
    }
}
