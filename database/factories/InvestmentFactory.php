<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InvestmentStatus;
use App\Models\Client;
use App\Models\Investment;
use App\Models\InvestmentProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Investment>
 *
 * Builds a draft investment header. Real funding/activation goes through the
 * domain Actions, not this factory.
 */
class InvestmentFactory extends Factory
{
    protected $model = Investment::class;

    public function definition(): array
    {
        return [
            'investment_product_id' => InvestmentProduct::factory(),
            'client_id' => Client::factory(),
            'currency' => 'USD',
            'amount_minor' => 1_000_000, // $10,000
            'funded_minor' => 0,
            'status' => InvestmentStatus::Draft->value,
        ];
    }
}
