<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ReconciliationStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 *
 * For lightweight tests of headers/policies. Real, balanced transactions are
 * created through the Ledger / maker-checker Actions, not this factory.
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'reference' => 'TXN-T'.fake()->unique()->numberBetween(1, 9_999_999),
            'type' => TransactionType::Deposit->value,
            'status' => TransactionStatus::Pending->value,
            'amount_minor' => 10_000,
            'currency' => 'USD',
            'reconciliation_status' => ReconciliationStatus::Unreconciled->value,
        ];
    }

    public function settled(): static
    {
        return $this->state(fn (): array => [
            'status' => TransactionStatus::Settled->value,
            'posted_at' => now(),
        ]);
    }
}
