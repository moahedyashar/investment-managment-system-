<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Models\Account;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('rejects a withdrawal that would overdraw a non-negative account', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(50, 'USD'), (string) Str::uuid());

    WithdrawFunds::run($account, Money::of(80, 'USD'), (string) Str::uuid());
})->throws(InsufficientFunds::class);

it('leaves the balance untouched when a withdrawal is rejected', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(50, 'USD'), (string) Str::uuid());

    try {
        WithdrawFunds::run($account, Money::of(80, 'USD'), (string) Str::uuid());
    } catch (InsufficientFunds) {
        // expected
    }

    expect($account->balance()->getMinorAmount()->toInt())->toBe(5_000);
});

it('cannot be overdrawn by two sequential withdrawals exceeding the balance', function () {
    // The snapshot lock serialises concurrent writers; here we prove the
    // invariant that the running balance can never go negative.
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());

    WithdrawFunds::run($account, Money::of(60, 'USD'), (string) Str::uuid());

    expect(fn () => WithdrawFunds::run($account, Money::of(60, 'USD'), (string) Str::uuid()))
        ->toThrow(InsufficientFunds::class);

    expect($account->balance()->getMinorAmount()->toInt())->toBe(4_000)
        ->toBeGreaterThanOrEqual(0);
});

it('permits a negative balance on an allow_negative account', function () {
    $account = Account::factory()->allowNegative()->create();

    WithdrawFunds::run($account, Money::of(25, 'USD'), (string) Str::uuid());

    expect($account->balance()->getMinorAmount()->toInt())->toBe(-2_500);
});
