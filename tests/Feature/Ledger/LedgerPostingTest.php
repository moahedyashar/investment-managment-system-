<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\TransferFunds;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Models\Account;
use Brick\Money\Money;
use Illuminate\Support\Str;

function wallet(string $currency = 'USD'): Account
{
    return Account::factory()->currency($currency)->create();
}

function minor(Account $account): int
{
    return $account->balance()->getMinorAmount()->toInt();
}

it('deposits, withdraws and transfers with correct snapshot balances', function () {
    $a = wallet();
    $b = wallet();

    DepositFunds::run($a, Money::of(100, 'USD'), (string) Str::uuid());
    expect(minor($a))->toBe(10_000);

    WithdrawFunds::run($a, Money::of(40, 'USD'), (string) Str::uuid());
    expect(minor($a))->toBe(6_000);

    TransferFunds::run($a, $b, Money::of(25, 'USD'), (string) Str::uuid());
    expect(minor($a))->toBe(3_500)
        ->and(minor($b))->toBe(2_500);
});

it('posts exactly two balanced lines per transaction', function () {
    $a = wallet();

    $txn = DepositFunds::run($a, Money::of(100, 'USD'), (string) Str::uuid());
    $txn->load('lines');

    expect($txn->lines)->toHaveCount(2)
        ->and($txn->lines->sum(fn ($line) => $line->signedMinor()))->toBe(0);
});

it('writes immutable lines with no updated_at column', function () {
    $a = wallet();
    $txn = DepositFunds::run($a, Money::of(10, 'USD'), (string) Str::uuid());

    $line = $txn->lines()->first();

    expect($line->amount_minor)->toBe(1_000)
        ->and($line->getAttributes())->not->toHaveKey('updated_at');
});

it('keeps the snapshot in agreement with the sum of ledger lines', function () {
    $a = wallet();

    DepositFunds::run($a, Money::of(100, 'USD'), (string) Str::uuid());
    WithdrawFunds::run($a, Money::of(30, 'USD'), (string) Str::uuid());

    expect($a->balanceFromLines()->getMinorAmount()->toInt())
        ->toBe(minor($a))
        ->toBe(7_000);
});
