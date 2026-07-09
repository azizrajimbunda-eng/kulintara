<?php

namespace Database\Seeders;

use App\Models\FundCluster;
use Illuminate\Database\Seeder;

class FundClusterSeeder extends Seeder
{
    /**
     * Seed the seven GAM for NGAs fund clusters.
     */
    public function run(): void
    {
        $clusters = [
            ['code' => '01', 'name' => 'Regular Agency Fund'],
            ['code' => '02', 'name' => 'Foreign-Assisted Projects Fund'],
            ['code' => '03', 'name' => 'Special Account - Locally Funded/Domestic Grants Fund'],
            ['code' => '04', 'name' => 'Special Account - Foreign Assisted/Foreign Grants Fund'],
            ['code' => '05', 'name' => 'Internally Generated Funds'],
            ['code' => '06', 'name' => 'Business Related Funds'],
            ['code' => '07', 'name' => 'Trust Receipts'],
        ];

        foreach ($clusters as $cluster) {
            FundCluster::updateOrCreate(
                ['code' => $cluster['code']],
                ['name' => $cluster['name'], 'is_active' => true],
            );
        }
    }
}
