<?php

namespace Database\Seeders;

use App\Models\AccountingPeriod;
use Illuminate\Database\Seeder;

class AccountingPeriodSeeder extends Seeder
{
    /**
     * Seed monthly accounting periods for 2025-2027, all open.
     */
    public function run(): void
    {
        $rows = [];

        foreach ([2025, 2026, 2027] as $year) {
            foreach (range(1, 12) as $month) {
                $rows[] = [
                    'year' => $year,
                    'month' => $month,
                    'status' => 'open',
                ];
            }
        }

        AccountingPeriod::upsert($rows, ['year', 'month'], ['status']);
    }
}
