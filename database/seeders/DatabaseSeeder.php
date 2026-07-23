<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database in dependency order.
     */
    public function run(): void
    {
        $this->call([
            FundClusterSeeder::class,
            ChartOfAccountsSeeder::class,
            AccountingPeriodSeeder::class,
            AgencyProfileSeeder::class,
            UserSeeder::class,
            PayeeSeeder::class,
            BankAccountSeeder::class,
            DemoTransactionSeeder::class,
        ]);
    }
}
