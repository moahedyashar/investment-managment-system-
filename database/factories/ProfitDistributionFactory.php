<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DistributionStatus;
use App\Models\InvestmentProduct;
use App\Models\ProfitDistribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfitDistribution>
 */
class ProfitDistributionFactory extends Factory
{
    protected $model = ProfitDistribution::class;

    public function definition(): array
    {
        return [
            'investment_product_id' => InvestmentProduct::factory(),
            'currency' => 'USD',
            'gross_profit_minor' => 1_000_000, // $10,000
            'tax_withholding_bps' => 0,
            'performance_fee_bps' => 0,
            'status' => DistributionStatus::Draft->value,
        ];
    }
}
