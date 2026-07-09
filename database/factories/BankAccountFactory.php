<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\FundCluster;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BankAccount>
 */
class BankAccountFactory extends Factory
{
    protected $model = BankAccount::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'LBP '.ucwords(fake()->words(2, true)).' Account',
            'bank_name' => 'Land Bank of the Philippines',
            'account_no' => fake()->unique()->numerify('####-####-##'),
            'fund_cluster_id' => FundCluster::factory(),
            'account_id' => Account::factory()->asset(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
