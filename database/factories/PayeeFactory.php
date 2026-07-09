<?php

namespace Database\Factories;

use App\Models\Payee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payee>
 */
class PayeeFactory extends Factory
{
    protected $model = Payee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'tin' => fake()->numerify('###-###-###-000'),
            'address' => fake()->address(),
            'type' => fake()->randomElement(['supplier', 'employee', 'officer', 'other']),
            'is_active' => true,
        ];
    }

    public function supplier(): static
    {
        return $this->state(fn () => ['type' => 'supplier']);
    }

    public function employee(): static
    {
        return $this->state(fn () => ['name' => fake()->name(), 'type' => 'employee']);
    }

    public function officer(): static
    {
        return $this->state(fn () => ['name' => fake()->name(), 'type' => 'officer']);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
