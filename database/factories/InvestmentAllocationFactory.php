<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Investment;
use App\Models\InvestmentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestmentAllocation>
 */
class InvestmentAllocationFactory extends Factory
{
    protected $model = InvestmentAllocation::class;

    public function definition(): array
    {
        return [
            'investment_id' => Investment::factory(),
            'asset_class' => fake()->randomElement(['Equities', 'Fixed income', 'Real estate', 'Cash']),
            'strategy' => fake()->randomElement(['Core', 'Satellite', 'Opportunistic']),
            'region' => fake()->randomElement(['North America', 'Europe', 'Asia', 'Global']),
            'weight_bps' => fake()->numberBetween(500, 5000),
        ];
    }
}
