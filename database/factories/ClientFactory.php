<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PartyStatus;
use App\Enums\RiskProfile;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'nationality' => fake()->country(),
            'national_id' => fake()->bothify('??######'),
            'risk_profile' => fake()->randomElement(RiskProfile::cases())->value,
            'source_of_funds' => fake()->randomElement(['Employment income', 'Business proceeds', 'Inheritance', 'Investment returns']),
            'status' => PartyStatus::Active->value,
            'relationship_manager_id' => null,
            'onboarded_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => PartyStatus::Pending->value, 'onboarded_at' => null]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => PartyStatus::Suspended->value]);
    }
}
