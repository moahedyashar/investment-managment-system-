<?php

declare(strict_types=1);

use App\Domain\Ledger\Actions\DepositFunds;
use App\Models\Account;
use App\Models\LedgerLine;
use Brick\Money\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function aLedgerLine(): LedgerLine
{
    $account = Account::factory()->create();
    $txn = DepositFunds::run($account, Money::of(10, 'USD'), (string) Str::uuid());

    return $txn->lines()->firstOrFail();
}

it('forbids updating a ledger line at the model layer', function () {
    $line = aLedgerLine();

    expect(fn () => $line->update(['amount_minor' => 999]))
        ->toThrow(RuntimeException::class);
});

it('forbids deleting a ledger line at the model layer', function () {
    $line = aLedgerLine();

    expect(fn () => $line->delete())
        ->toThrow(RuntimeException::class);
});

it('forbids updating a ledger line at the database layer (trigger)', function () {
    $line = aLedgerLine();

    expect(fn () => DB::table('ledger_lines')->where('id', $line->id)->update(['amount_minor' => 999]))
        ->toThrow(QueryException::class);
});

it('forbids deleting a ledger line at the database layer (trigger)', function () {
    $line = aLedgerLine();

    expect(fn () => DB::table('ledger_lines')->where('id', $line->id)->delete())
        ->toThrow(QueryException::class);
});
