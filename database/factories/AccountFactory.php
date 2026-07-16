<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountPurpose;
use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'purpose' => AccountPurpose::ClientWallet->value,
            'name' => fake()->firstName().' wallet',
            'currency' => 'USD',
            'allow_negative' => false,
            'status' => AccountStatus::Active->value,
            'owner_type' => (new Client)->getMorphClass(),
            'owner_id' => Client::factory(),
        ];
    }

    public function allowNegative(): static
    {
        return $this->state(fn (): array => ['allow_negative' => true]);
    }

    public function currency(string $currency): static
    {
        return $this->state(fn (): array => ['currency' => $currency]);
    }

    public function system(AccountPurpose $purpose = AccountPurpose::ExternalClearing): static
    {
        return $this->state(fn (): array => [
            'purpose' => $purpose->value,
            'owner_type' => null,
            'owner_id' => null,
            'allow_negative' => true,
        ]);
    }
}
