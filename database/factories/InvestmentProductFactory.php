<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvestmentProductType;
use App\Enums\ProductStatus;
use App\Enums\RiskLevel;
use App\Models\InvestmentProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvestmentProduct>
 */
class InvestmentProductFactory extends Factory
{
    protected $model = InvestmentProduct::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Growth', 'Income', 'Balanced', 'Frontier']).' '.fake()->randomElement(['Fund', 'Note', 'Round']),
            'type' => fake()->randomElement(InvestmentProductType::cases())->value,
            'risk_level' => fake()->randomElement(RiskLevel::cases())->value,
            'currency' => 'USD',
            'min_amount_minor' => 100_000,        // $1,000
            'max_amount_minor' => 100_000_000,    // $1,000,000
            'duration_days' => 365,
            'lock_in_days' => 90,
            'expected_return_bps' => fake()->numberBetween(300, 1500),
            'early_exit_fee_bps' => 200,
            'status' => ProductStatus::Open->value,
            'description' => fake()->sentence(12),
        ];
    }

    public function open(): static
    {
        return $this->state(fn (): array => ['status' => ProductStatus::Open->value]);
    }
}
