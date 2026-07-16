<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\ReverseTransaction;
use App\Domain\Shared\Exceptions\InvalidStateTransition;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Account;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('reverses a transaction, netting the balance and preserving the originals', function () {
    $account = Account::factory()->create();
    $deposit = DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());

    expect($account->balance()->getMinorAmount()->toInt())->toBe(10_000);

    $reversal = ReverseTransaction::run($deposit, (string) Str::uuid());

    expect($account->balance()->getMinorAmount()->toInt())->toBe(0)
        ->and($reversal->type)->toBe(TransactionType::Reversal)
        ->and($reversal->reverses_transaction_id)->toBe($deposit->id)
        ->and($deposit->fresh()->status)->toBe(TransactionStatus::Reversed)
        // Original lines remain untouched.
        ->and($deposit->lines()->count())->toBe(2)
        ->and($reversal->lines()->count())->toBe(2);
});

it('refuses to reverse the same transaction twice', function () {
    $account = Account::factory()->create();
    $deposit = DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());

    ReverseTransaction::run($deposit, (string) Str::uuid());

    expect(fn () => ReverseTransaction::run($deposit->fresh(), (string) Str::uuid()))
        ->toThrow(InvalidStateTransition::class);
});
