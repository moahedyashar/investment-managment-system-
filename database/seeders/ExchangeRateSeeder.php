<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ExchangeRate;
use Illuminate\Database\Seeder;

class ExchangeRateSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['USD', 'EUR', '0.9200000000'],
            ['EUR', 'USD', '1.0870000000'],
            ['USD', 'GBP', '0.7900000000'],
            ['GBP', 'USD', '1.2660000000'],
        ];

        foreach ($rates as [$base, $quote, $rate]) {
            ExchangeRate::query()->updateOrCreate(
                ['base_currency' => $base, 'quote_currency' => $quote],
                ['rate' => $rate, 'provider' => 'manual', 'effective_at' => now()],
            );
        }
    }
}
