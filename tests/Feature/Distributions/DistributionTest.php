<?php

declare(strict_types=1);

use App\Domain\Distributions\DistributeProfit;
use App\Domain\Investments\ActivateInvestment;
use App\Domain\Investments\FundInvestment;
use App\Domain\Investments\RegisterInvestment;
use App\Domain\Investments\SubmitInvestmentForApproval;
use App\Domain\Ledger\Actions\DepositFunds;
use App\Enums\DistributionStatus;
use App\Models\Account;
use App\Models\Investment;
use App\Models\InvestmentProduct;
use App\Models\LedgerLine;
use App\Models\ProfitDistribution;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Str;

function activeInvestment(InvestmentProduct $product, int $amountMajor): Investment
{
    $wallet = Account::factory()->currency($product->currency)->create();
    DepositFunds::run($wallet, Money::of($amountMajor + 5_000, $product->currency), (string) Str::uuid());

    $investment = RegisterInvestment::run($product, $wallet->owner, Money::of($amountMajor, $product->currency), $wallet);
    SubmitInvestmentForApproval::run($investment);
    FundInvestment::run($investment, Money::of($amountMajor, $product->currency));
    ActivateInvestment::run($investment->fresh(), User::factory()->create());

    return $investment->fresh();
}

it('splits a pool across investments proportionally to funded amount', function () {
    $product = InvestmentProduct::factory()->create(['currency' => 'USD', 'min_amount_minor' => 100_000, 'max_amount_minor' => 100_000_000]);
    $small = activeInvestment($product, 1_000);   // weight 100,000
    $large = activeInvestment($product, 3_000);   // weight 300,000

    $dist = ProfitDistribution::factory()->create([
        'investment_product_id' => $product->id,
        'currency' => 'USD',
        'gross_profit_minor' => 100_000, // $1,000 pool
    ]);

    DistributeProfit::run($dist);

    $allocations = $dist->allocations()->get();
    $bySmall = $allocations->firstWhere('investment_id', $small->id);
    $byLarge = $allocations->firstWhere('investment_id', $large->id);

    expect($allocations)->toHaveCount(2)
        ->and($bySmall->gross_share_minor)->toBe(25_000)
        ->and($byLarge->gross_share_minor)->toBe(75_000)
        ->and((int) $allocations->sum('gross_share_minor'))->toBe(100_000); // reconciles to pool
});

it('allocates the rounding remainder deterministically with no leakage', function () {
    $product = InvestmentProduct::factory()->create(['currency' => 'USD', 'min_amount_minor' => 100_000, 'max_amount_minor' => 100_000_000]);
    activeInvestment($product, 1_000);
    activeInvestment($product, 1_000);
    activeInvestment($product, 1_000);

    $dist = ProfitDistribution::factory()->create([
        'investment_product_id' => $product->id,
        'currency' => 'USD',
        'gross_profit_minor' => 100_000, // /3 = 33,333.33
    ]);

    DistributeProfit::run($dist);

    $shares = $dist->allocations()->orderBy('investment_id')->pluck('gross_share_minor')->all();

    expect($shares)->toBe([33_334, 33_333, 33_333])
        ->and(array_sum($shares))->toBe(100_000);
});

it('nets out performance fee and tax per share, gross = fee + tax + net', function () {
    $product = InvestmentProduct::factory()->create(['currency' => 'USD', 'min_amount_minor' => 100_000, 'max_amount_minor' => 100_000_000]);
    activeInvestment($product, 2_000);

    $dist = ProfitDistribution::factory()->create([
        'investment_product_id' => $product->id,
        'currency' => 'USD',
        'gross_profit_minor' => 100_000,
        'performance_fee_bps' => 1_000, // 10%
        'tax_withholding_bps' => 500,   // 5%
    ]);

    DistributeProfit::run($dist);

    $alloc = $dist->allocations()->first();

    expect($alloc->gross_share_minor)->toBe(100_000)
        ->and($alloc->fee_minor)->toBe(10_000)                 // 10% of 100,000
        ->and($alloc->tax_minor)->toBe(4_500)                  // 5% of (100,000 - 10,000)
        ->and($alloc->net_share_minor)->toBe(85_500)
        ->and($alloc->fee_minor + $alloc->tax_minor + $alloc->net_share_minor)->toBe($alloc->gross_share_minor);
});

it('does not double-pay when distributed twice', function () {
    $product = InvestmentProduct::factory()->create(['currency' => 'USD', 'min_amount_minor' => 100_000, 'max_amount_minor' => 100_000_000]);
    $investment = activeInvestment($product, 2_000);

    $dist = ProfitDistribution::factory()->create([
        'investment_product_id' => $product->id,
        'currency' => 'USD',
        'gross_profit_minor' => 100_000,
    ]);

    DistributeProfit::run($dist);
    $balanceAfterFirst = $investment->account->balance()->getMinorAmount()->toInt();

    DistributeProfit::run($dist->fresh()); // idempotent no-op

    expect($dist->fresh()->status)->toBe(DistributionStatus::Distributed)
        ->and($dist->allocations()->count())->toBe(1)
        ->and($investment->account->balance()->getMinorAmount()->toInt())->toBe($balanceAfterFirst);
});

it('keeps the ledger globally balanced after distribution', function () {
    $product = InvestmentProduct::factory()->create(['currency' => 'USD', 'min_amount_minor' => 100_000, 'max_amount_minor' => 100_000_000]);
    activeInvestment($product, 2_000);

    $dist = ProfitDistribution::factory()->create([
        'investment_product_id' => $product->id,
        'currency' => 'USD',
        'gross_profit_minor' => 100_000,
        'performance_fee_bps' => 1_000,
        'tax_withholding_bps' => 500,
    ]);

    DistributeProfit::run($dist);

    $net = (int) LedgerLine::query()
        ->selectRaw("SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END) AS net")
        ->value('net');

    expect($net)->toBe(0);
});
