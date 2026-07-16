<?php

declare(strict_types=1);

use App\Domain\Analytics\Metrics;
use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Models\Account;
use App\Models\PerformanceSnapshot;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('computes deposits, withdrawals and net inflows from the ledger', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(1_000, 'USD'), (string) Str::uuid());
    DepositFunds::run($account, Money::of(500, 'USD'), (string) Str::uuid());
    WithdrawFunds::run($account, Money::of(200, 'USD'), (string) Str::uuid());

    $metrics = app(Metrics::class);

    expect($metrics->totalDeposits()->getMinorAmount()->toInt())->toBe(150_000)
        ->and($metrics->totalWithdrawals()->getMinorAmount()->toInt())->toBe(20_000)
        ->and($metrics->netInflows()->getMinorAmount()->toInt())->toBe(130_000);
});

it('reflects client wallet balances in AUM', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(1_000, 'USD'), (string) Str::uuid());

    expect(app(Metrics::class)->aum()->getMinorAmount()->toInt())->toBe(100_000)
        ->and($account->balance()->getMinorAmount()->toInt())->toBe(100_000);
});

it('captures a daily performance snapshot idempotently', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(1_000, 'USD'), (string) Str::uuid());

    $this->artisan('snapshots:capture')->assertSuccessful();
    $this->artisan('snapshots:capture')->assertSuccessful(); // same day = update, not duplicate

    $snapshot = PerformanceSnapshot::query()->whereDate('captured_on', today())->first();

    expect(PerformanceSnapshot::query()->count())->toBe(1)
        ->and($snapshot->aum_minor)->toBe(100_000)
        ->and($snapshot->deposits_minor)->toBe(100_000);
});
