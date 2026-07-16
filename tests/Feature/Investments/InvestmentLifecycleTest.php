<?php

declare(strict_types=1);

use App\Domain\Investments\ActivateInvestment;
use App\Domain\Investments\Exceptions\InvestmentAmountOutOfRange;
use App\Domain\Investments\ExitInvestment;
use App\Domain\Investments\FundInvestment;
use App\Domain\Investments\RegisterInvestment;
use App\Domain\Investments\SubmitInvestmentForApproval;
use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Domain\Transactions\Exceptions\SelfApprovalNotAllowed;
use App\Enums\InvestmentStatus;
use App\Models\Account;
use App\Models\Client;
use App\Models\InvestmentProduct;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Str;

/**
 * @return array{0: Client, 1: Account, 2: InvestmentProduct}
 */
function investmentFixtures(): array
{
    $wallet = Account::factory()->currency('USD')->create();
    DepositFunds::run($wallet, Money::of(10_000, 'USD'), (string) Str::uuid());

    $product = InvestmentProduct::factory()->create([
        'currency' => 'USD',
        'min_amount_minor' => 100_000,    // $1,000
        'max_amount_minor' => 5_000_000,  // $50,000
        'early_exit_fee_bps' => 200,      // 2%
        'duration_days' => 365,
    ]);

    return [$wallet->owner, $wallet, $product];
}

it('rejects an amount below the product minimum', function () {
    [$client, $wallet, $product] = investmentFixtures();

    RegisterInvestment::run($product, $client, Money::of(500, 'USD'), $wallet);
})->throws(InvestmentAmountOutOfRange::class);

it('rejects an amount above the product maximum', function () {
    [$client, $wallet, $product] = investmentFixtures();

    RegisterInvestment::run($product, $client, Money::of(60_000, 'USD'), $wallet);
})->throws(InvestmentAmountOutOfRange::class);

it('funds an investment, debiting the wallet and crediting holding', function () {
    [$client, $wallet, $product] = investmentFixtures();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);

    FundInvestment::run($investment, Money::of(2_000, 'USD'));

    $holding = app(SystemAccounts::class)->holding('USD');

    expect($wallet->balance()->getMinorAmount()->toInt())->toBe(800_000)       // 10,000 - 2,000
        ->and($investment->fresh()->funded_minor)->toBe(200_000)
        ->and($investment->fresh()->isFullyFunded())->toBeTrue()
        ->and($holding->balance()->getMinorAmount()->toInt())->toBe(200_000);
});

it('supports partial funding', function () {
    [$client, $wallet, $product] = investmentFixtures();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);

    FundInvestment::run($investment, Money::of(1_000, 'USD'));
    expect($investment->fresh()->isFullyFunded())->toBeFalse()
        ->and($investment->fresh()->funded_minor)->toBe(100_000);

    FundInvestment::run($investment->fresh(), Money::of(1_000, 'USD'));
    expect($investment->fresh()->isFullyFunded())->toBeTrue();
});

it('refuses to fund beyond the committed amount', function () {
    [$client, $wallet, $product] = investmentFixtures();
    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);

    FundInvestment::run($investment, Money::of(3_000, 'USD'));
})->throws(InvalidStateTransition::class);

it('requires full funding before activation', function () {
    [$client, $wallet, $product] = investmentFixtures();
    $approver = User::factory()->create();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);

    ActivateInvestment::run($investment->fresh(), $approver);
})->throws(InvalidStateTransition::class);

it('blocks the creator from activating their own investment', function () {
    [$client, $wallet, $product] = investmentFixtures();
    $maker = User::factory()->create();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet, $maker->id);
    SubmitInvestmentForApproval::run($investment);
    FundInvestment::run($investment, Money::of(2_000, 'USD'));

    ActivateInvestment::run($investment->fresh(), $maker);
})->throws(SelfApprovalNotAllowed::class);

it('activates a fully funded investment and sets its dates', function () {
    [$client, $wallet, $product] = investmentFixtures();
    $approver = User::factory()->create();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);
    FundInvestment::run($investment, Money::of(2_000, 'USD'));

    $active = ActivateInvestment::run($investment->fresh(), $approver);

    expect($active->status)->toBe(InvestmentStatus::Active)
        ->and($active->start_date)->not->toBeNull()
        ->and($active->maturity_date)->not->toBeNull();
});

it('returns principal less the early-exit fee on early exit', function () {
    [$client, $wallet, $product] = investmentFixtures();
    $approver = User::factory()->create();

    $investment = RegisterInvestment::run($product, $client, Money::of(2_000, 'USD'), $wallet);
    SubmitInvestmentForApproval::run($investment);
    FundInvestment::run($investment, Money::of(2_000, 'USD'));      // wallet 8,000
    ActivateInvestment::run($investment->fresh(), $approver);

    ExitInvestment::run($investment->fresh(), 'Client requested');

    // 8,000 + 2,000 principal - 40 (2% of 2,000) = 9,960
    expect($wallet->balance()->getMinorAmount()->toInt())->toBe(996_000)
        ->and($investment->fresh()->status)->toBe(InvestmentStatus::Exited);
});
