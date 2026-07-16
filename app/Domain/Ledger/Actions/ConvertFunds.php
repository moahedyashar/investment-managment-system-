<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Actions;

use App\Domain\Ledger\Entry;
use App\Domain\Ledger\Events\FundsTransferred;
use App\Domain\Ledger\Exceptions\CurrencyMismatch;
use App\Domain\Ledger\Exceptions\MissingExchangeRate;
use App\Domain\Ledger\Ledger;
use App\Domain\Ledger\SystemAccounts;
use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\ExchangeRate;
use App\Models\Transaction;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use InvalidArgumentException;

/**
 * Cross-currency transfer/conversion. Posts a transaction whose lines net to
 * zero PER CURRENCY (per the Phase-4 invariant): the source currency leg moves
 * the amount from the source account into the FX-position account, and the
 * target currency leg moves the converted amount from the FX-position account
 * into the destination. The rate used is recorded on the transaction.
 */
final class ConvertFunds implements Action
{
    use AsAction;

    public function __construct(
        private readonly Ledger $ledger,
        private readonly SystemAccounts $system,
    ) {}

    public function handle(
        Account $from,
        Account $to,
        Money $amount,
        string $idempotencyKey,
        ?int $initiatedBy = null,
        ?string $rateOverride = null,
    ): Transaction {
        $base = $from->currency;
        $quote = $to->currency;

        if ($amount->getCurrency()->getCurrencyCode() !== $base) {
            throw CurrencyMismatch::make($base, $amount->getCurrency()->getCurrencyCode());
        }

        if ($base === $quote) {
            throw new InvalidArgumentException('Use TransferFunds for same-currency moves.');
        }

        $rate = $rateOverride ?? ExchangeRate::latestRate($base, $quote);

        if ($rate === null) {
            throw MissingExchangeRate::for($base, $quote);
        }

        $converted = $amount->convertedTo($quote, $rate, null, RoundingMode::HALF_UP);

        $fxFrom = $this->system->fxPosition($base);
        $fxTo = $this->system->fxPosition($quote);

        $transaction = $this->ledger->post(
            type: TransactionType::Transfer,
            entries: [
                Entry::debit($from, $amount),
                Entry::credit($fxFrom, $amount),
                Entry::debit($fxTo, $converted),
                Entry::credit($to, $converted),
            ],
            idempotencyKey: $idempotencyKey,
            headlineAmount: $amount,
            initiatedBy: $initiatedBy,
            description: "FX conversion {$base} → {$quote}",
            meta: [
                'rate' => (string) $rate,
                'from_currency' => $base,
                'to_currency' => $quote,
                'from_minor' => $amount->getMinorAmount()->toInt(),
                'converted_minor' => $converted->getMinorAmount()->toInt(),
                'from_account_id' => $from->getKey(),
                'to_account_id' => $to->getKey(),
            ],
        );

        if ($transaction->wasRecentlyCreated) {
            FundsTransferred::dispatch($transaction);
        }

        return $transaction;
    }
}
