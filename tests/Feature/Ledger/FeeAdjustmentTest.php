<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\RecordAdjustment;
use App\Domain\Ledger\Actions\RecordFee;
use App\Domain\Ledger\Exceptions\InsufficientFunds;
use App\Enums\LedgerDirection;
use App\Models\Account;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('charges a fee from the account to fee income', function () {
    $account = Account::factory()->create();
    DepositFunds::run($account, Money::of(100, 'USD'), (string) Str::uuid());

    RecordFee::run($account, Money::of(5, 'USD'), (string) Str::uuid());

    expect($account->balance()->getMinorAmount()->toInt())->toBe(9_500);
});

it('applies a credit adjustment that increases the balance', function () {
    $account = Account::factory()->create();

    RecordAdjustment::run($account, Money::of(20, 'USD'), LedgerDirection::Credit, (string) Str::uuid());

    expect($account->balance()->getMinorAmount()->toInt())->toBe(2_000);
});

it('rejects a debit adjustment that would overdraw the account', function () {
    $account = Account::factory()->create();

    RecordAdjustment::run($account, Money::of(20, 'USD'), LedgerDirection::Debit, (string) Str::uuid());
})->throws(InsufficientFunds::class);
