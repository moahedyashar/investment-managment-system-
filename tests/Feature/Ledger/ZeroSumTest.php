<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Domain\Ledger\Actions\RecordFee;
use App\Domain\Ledger\Actions\TransferFunds;
use App\Domain\Ledger\Actions\WithdrawFunds;
use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Exceptions\UnbalancedTransaction;
use App\Domain\Ledger\Ledger;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\LedgerLine;
use Brick\Money\Money;
use Illuminate\Support\Str;

it('keeps the entire ledger summing to zero after many postings', function () {
    $a = Account::factory()->create();
    $b = Account::factory()->create();

    DepositFunds::run($a, Money::of(100, 'USD'), (string) Str::uuid());
    WithdrawFunds::run($a, Money::of(30, 'USD'), (string) Str::uuid());
    TransferFunds::run($a, $b, Money::of(20, 'USD'), (string) Str::uuid());
    RecordFee::run($a, Money::of(5, 'USD'), (string) Str::uuid());

    $net = (int) LedgerLine::query()
        ->selectRaw("SUM(CASE WHEN direction = 'credit' THEN amount_minor ELSE -amount_minor END) AS net")
        ->value('net');

    expect($net)->toBe(0);
});

it('rejects an unbalanced posting before touching the database', function () {
    $a = Account::factory()->create();
    $b = Account::factory()->create();
    $ledger = app(Ledger::class);

    expect(fn () => $ledger->post(
        type: TransactionType::Transfer,
        entries: [
            Entry::debit($a, Money::of(10, 'USD')),
            Entry::credit($b, Money::of(5, 'USD')),
        ],
        idempotencyKey: (string) Str::uuid(),
    ))->toThrow(UnbalancedTransaction::class);

    expect(LedgerLine::query()->count())->toBe(0);
});
