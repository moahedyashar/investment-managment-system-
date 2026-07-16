<?php

declare(strict_types=1);

namespace App\Domain\Investments;

use App\Domain\Investments\Exceptions\InvestmentAmountOutOfRange;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\InvestmentStatus;
use App\Models\Account;
use App\Models\Client;
use App\Models\Investment;
use App\Models\InvestmentProduct;
use Brick\Money\Money;

/**
 * Creates a draft investment for a client in a product, validating the amount
 * against the product's limits and resolving the funding (client wallet) and
 * holding accounts. No money moves yet.
 */
final class RegisterInvestment implements Action
{
    use AsAction;

    public function __construct(private readonly SystemAccounts $system) {}

    public function handle(
        InvestmentProduct $product,
        Client $client,
        Money $amount,
        Account $wallet,
        ?int $createdBy = null,
    ): Investment {
        if (! $product->isAmountWithinLimits($amount)) {
            throw InvestmentAmountOutOfRange::make();
        }

        $currency = $amount->getCurrency()->getCurrencyCode();
        $holding = $this->system->holding($currency);

        return Investment::create([
            'investment_product_id' => $product->getKey(),
            'client_id' => $client->getKey(),
            'account_id' => $wallet->getKey(),
            'holding_account_id' => $holding->getKey(),
            'currency' => $currency,
            'amount_minor' => $amount->getMinorAmount()->toInt(),
            'funded_minor' => 0,
            'expected_return_minor' => $this->expectedReturn($product, $amount)->getMinorAmount()->toInt(),
            'status' => InvestmentStatus::Draft,
            'created_by' => $createdBy,
        ]);
    }

    private function expectedReturn(InvestmentProduct $product, Money $amount): Money
    {
        // amount * expected_return_bps / 10000, integer minor-unit math.
        $minor = intdiv($amount->getMinorAmount()->toInt() * (int) $product->expected_return_bps, 10_000);

        return Money::ofMinor($minor, $amount->getCurrency());
    }
}
