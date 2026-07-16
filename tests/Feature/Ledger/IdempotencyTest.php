<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Models\Account;
use App\Models\Transaction;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('treats a re-submitted idempotency key as a no-op', function () {
    $account = Account::factory()->create();
    $key = (string) Str::uuid();

    $first = DepositFunds::run($account, Money::of(100, 'USD'), $key);
    $second = DepositFunds::run($account, Money::of(100, 'USD'), $key);

    expect($second->id)->toBe($first->id)
        ->and(Transaction::query()->where('idempotency_key', $key)->count())->toBe(1)
        // Balance reflects a single deposit, not two.
        ->and($account->balance()->getMinorAmount()->toInt())->toBe(10_000);
});
