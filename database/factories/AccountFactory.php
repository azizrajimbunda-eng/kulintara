<?php

namespace Database\Factories;

use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    /**
     * Default: a postable, active asset account with a unique 8-digit code.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => '1'.fake()->unique()->numerify('#######'),
            'title' => ucwords(fake()->words(3, true)),
            'account_group' => 'asset',
            'normal_balance' => 'debit',
            'is_contra' => false,
            'is_postable' => true,
            'is_active' => true,
            'description' => null,
        ];
    }

    public function asset(): static
    {
        return $this->state(fn () => [
            'code' => '1'.fake()->unique()->numerify('#######'),
            'account_group' => 'asset',
            'normal_balance' => 'debit',
        ]);
    }

    public function liability(): static
    {
        return $this->state(fn () => [
            'code' => '2'.fake()->unique()->numerify('#######'),
            'account_group' => 'liability',
            'normal_balance' => 'credit',
        ]);
    }

    public function equity(): static
    {
        return $this->state(fn () => [
            'code' => '3'.fake()->unique()->numerify('#######'),
            'account_group' => 'equity',
            'normal_balance' => 'credit',
        ]);
    }

    public function income(): static
    {
        return $this->state(fn () => [
            'code' => '4'.fake()->unique()->numerify('#######'),
            'account_group' => 'income',
            'normal_balance' => 'credit',
        ]);
    }

    public function expense(): static
    {
        return $this->state(fn () => [
            'code' => '5'.fake()->unique()->numerify('#######'),
            'account_group' => 'expense',
            'normal_balance' => 'debit',
        ]);
    }

    /**
     * Mark as contra and flip the normal balance accumulated so far.
     * Apply after a group state, e.g. Account::factory()->asset()->contra().
     */
    public function contra(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_contra' => true,
            'normal_balance' => ($attributes['normal_balance'] ?? 'debit') === 'debit' ? 'credit' : 'debit',
        ]);
    }

    public function nonPostable(): static
    {
        return $this->state(fn () => ['is_postable' => false]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
