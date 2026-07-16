<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\ConvertFunds;
use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Exceptions\MissingExchangeRate;
use App\Models\Account;
use App\Models\ExchangeRate;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('converts across currencies with balanced per-currency legs and records the rate', function () {
    $usd = Account::factory()->currency('USD')->create();
    $eur = Account::factory()->currency('EUR')->create();
    DepositFunds::run($usd, Money::of(1_000, 'USD'), (string) Str::uuid());
    ExchangeRate::factory()->pair('USD', 'EUR', '0.9000000000')->create();

    $txn = ConvertFunds::run($usd, $eur, Money::of(100, 'USD'), (string) Str::uuid());

    expect($usd->balance()->getMinorAmount()->toInt())->toBe(90_000)   // 1,000 − 100 USD
        ->and($eur->balance()->getMinorAmount()->toInt())->toBe(9_000)  // 100 × 0.90 = 90 EUR
        ->and($txn->meta['rate'])->toBe('0.9000000000');

    foreach (['USD', 'EUR'] as $currency) {
        $net = (int) $txn->lines()->where('currency', $currency)
            ->selectRaw("SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END) AS n")
            ->value('n');

        expect($net)->toBe(0);
    }
});

it('refuses to convert when no exchange rate exists', function () {
    $usd = Account::factory()->currency('USD')->create();
    $gbp = Account::factory()->currency('GBP')->create();
    DepositFunds::run($usd, Money::of(100, 'USD'), (string) Str::uuid());

    ConvertFunds::run($usd, $gbp, Money::of(50, 'USD'), (string) Str::uuid());
})->throws(MissingExchangeRate::class);
