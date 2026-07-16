<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FeeBasis;
use App\Enums\FeeType;
use App\Models\FeeRule;
use App\Models\InvestmentProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeRule>
 */
class FeeRuleFactory extends Factory
{
    protected $model = FeeRule::class;

    public function definition(): array
    {
        return [
            'investment_product_id' => InvestmentProduct::factory(),
            'name' => 'Management fee',
            'fee_type' => FeeType::Management->value,
            'basis' => FeeBasis::Principal->value,
            'rate_bps' => 150, // 1.5%
            'flat_minor' => null,
            'currency' => 'USD',
            'active' => true,
        ];
    }

    public function flat(int $minor): static
    {
        return $this->state(fn (): array => [
            'basis' => FeeBasis::Flat->value,
            'flat_minor' => $minor,
            'rate_bps' => 0,
        ]);
    }
}
