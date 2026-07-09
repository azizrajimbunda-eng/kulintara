<?php

namespace Database\Factories;

use App\Models\AgencyProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AgencyProfile>
 */
class AgencyProfileFactory extends Factory
{
    protected $model = AgencyProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'agency_name' => 'Ministry of '.ucwords(fake()->words(2, true)).' — BARMM',
            'agency_code' => strtoupper(fake()->unique()->lexify('????')),
            'address' => fake()->address(),
            'head_of_agency' => fake()->name(),
            'head_position' => 'Minister',
            'chief_accountant' => fake()->name().', CPA',
            'logo_path' => null,
        ];
    }
}
