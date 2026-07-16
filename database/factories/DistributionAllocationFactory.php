<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\DistributionAllocation;
use App\Models\Investment;
use App\Models\ProfitDistribution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionAllocation>
 */
class DistributionAllocationFactory extends Factory
{
    protected $model = DistributionAllocation::class;

    public function definition(): array
    {
        return [
            'profit_distribution_id' => ProfitDistribution::factory(),
            'investment_id' => Investment::factory(),
            'client_id' => Client::factory(),
            'currency' => 'USD',
            'gross_share_minor' => 100_000,
            'fee_minor' => 0,
            'tax_minor' => 0,
            'net_share_minor' => 100_000,
        ];
    }
}
