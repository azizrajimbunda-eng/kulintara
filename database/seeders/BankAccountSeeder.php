<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FundCluster;
use Illuminate\Database\Seeder;

class BankAccountSeeder extends Seeder
{
    /**
     * Seed two demo LBP bank accounts under fund cluster 01, mapped to the
     * cash-in-bank GL accounts (looked up by RCA code at runtime).
     */
    public function run(): void
    {
        $fundCluster = FundCluster::where('code', '01')->firstOrFail();
        $lcca = Account::where('code', '10102020')->firstOrFail();
        $mdsRegular = Account::where('code', '10104040')->firstOrFail();

        $bankAccounts = [
            [
                'name' => 'LBP Current Account - General Fund',
                'bank_name' => 'Land Bank of the Philippines',
                'account_no' => '0552-1044-15',
                'fund_cluster_id' => $fundCluster->id,
                'account_id' => $lcca->id,
            ],
            [
                'name' => 'LBP MDS Account - Regular',
                'bank_name' => 'Land Bank of the Philippines',
                'account_no' => '0552-9001-23',
                'fund_cluster_id' => $fundCluster->id,
                'account_id' => $mdsRegular->id,
            ],
        ];

        foreach ($bankAccounts as $bankAccount) {
            BankAccount::updateOrCreate(
                ['account_no' => $bankAccount['account_no']],
                [
                    'name' => $bankAccount['name'],
                    'bank_name' => $bankAccount['bank_name'],
                    'fund_cluster_id' => $bankAccount['fund_cluster_id'],
                    'account_id' => $bankAccount['account_id'],
                    'is_active' => true,
                ],
            );
        }
    }
}
