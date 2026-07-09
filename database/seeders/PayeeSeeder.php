<?php

namespace Database\Seeders;

use App\Models\Payee;
use Illuminate\Database\Seeder;

class PayeeSeeder extends Seeder
{
    /**
     * Seed varied demo payees (suppliers, employees, officers, others).
     */
    public function run(): void
    {
        $payees = [
            [
                'name' => 'Cotabato Office Solutions, Inc.',
                'tin' => '008-123-456-000',
                'address' => 'Sinsuat Avenue, Cotabato City',
                'type' => 'supplier',
            ],
            [
                'name' => 'Maguindanao Fuel and Petroleum Corp.',
                'tin' => '009-234-567-000',
                'address' => 'Gov. Gutierrez Avenue, Cotabato City',
                'type' => 'supplier',
            ],
            [
                'name' => 'Bangsamoro Printing Press',
                'tin' => '010-345-678-000',
                'address' => 'Quezon Avenue, Cotabato City',
                'type' => 'supplier',
            ],
            [
                'name' => 'Ranao Construction and Development Corp.',
                'tin' => '011-456-789-000',
                'address' => 'Marawi City, Lanao del Sur',
                'type' => 'supplier',
            ],
            [
                'name' => 'Amina P. Macarambon',
                'tin' => '112-567-890-000',
                'address' => 'Rosary Heights X, Cotabato City',
                'type' => 'employee',
            ],
            [
                'name' => 'Yusoph D. Alonto',
                'tin' => '113-678-901-000',
                'address' => 'Datu Odin Sinsuat, Maguindanao del Norte',
                'type' => 'officer',
            ],
            [
                'name' => 'Bureau of Internal Revenue - RDO 108',
                'tin' => null,
                'address' => 'BIR Building, Cotabato City',
                'type' => 'other',
            ],
            [
                'name' => 'Government Service Insurance System - Cotabato Branch',
                'tin' => null,
                'address' => 'GSIS Building, Cotabato City',
                'type' => 'other',
            ],
        ];

        foreach ($payees as $payee) {
            Payee::updateOrCreate(
                ['name' => $payee['name']],
                [
                    'tin' => $payee['tin'],
                    'address' => $payee['address'],
                    'type' => $payee['type'],
                    'is_active' => true,
                ],
            );
        }
    }
}
