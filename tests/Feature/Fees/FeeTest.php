<?php

declare(strict_types=1);

use App\Domain\Fees\ChargeFee;
use App\Domain\Fees\ComputeFee;
use App\Domain\Ledger\Actions\DepositFunds;
use App\Models\Account;
use App\Models\FeeRule;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('computes a percentage fee on the basis', function () {
    $rule = FeeRule::factory()->create(['rate_bps' => 150]); // 1.5%

    $fee = ComputeFee::run($rule, Money::of(10_000, 'USD'));

    expect($fee->getMinorAmount()->toInt())->toBe(15_000); // $150.00
});

it('computes a flat fee regardless of basis', function () {
    $rule = FeeRule::factory()->flat(5_000)->create();

    $fee = ComputeFee::run($rule, Money::of(99_999, 'USD'));

    expect($fee->getMinorAmount()->toInt())->toBe(5_000);
});

it('charges a fee to the ledger, debiting the account', function () {
    $rule = FeeRule::factory()->create(['rate_bps' => 200]); // 2%
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(1_000, 'USD'), (string) Str::uuid());

    ChargeFee::run($rule, $account, Money::of(1_000, 'USD'), (string) Str::uuid());

    // 2% of $1,000 = $20 → balance 1,000 - 20 = 980
    expect($account->balance()->getMinorAmount()->toInt())->toBe(98_000);
});

it('does not post a zero fee', function () {
    $rule = FeeRule::factory()->create(['rate_bps' => 0]);
    $account = Account::factory()->create();

    $result = ChargeFee::run($rule, $account, Money::of(1_000, 'USD'), (string) Str::uuid());

    expect($result)->toBeNull();
});
