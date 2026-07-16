<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    protected $model = ExchangeRate::class;

    public function definition(): array
    {
        return [
            'base_currency' => 'USD',
            'quote_currency' => 'EUR',
            'rate' => '0.9000000000',
            'provider' => 'manual',
            'effective_at' => now(),
        ];
    }

    public function pair(string $base, string $quote, string $rate): static
    {
        return $this->state(fn (): array => [
            'base_currency' => $base,
            'quote_currency' => $quote,
            'rate' => $rate,
        ]);
    }
}
