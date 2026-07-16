<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PartyStatus;
use App\Enums\StakeholderType;
use App\Models\Stakeholder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stakeholder>
 */
class StakeholderFactory extends Factory
{
    protected $model = Stakeholder::class;

    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'stakeholder_type' => fake()->randomElement(StakeholderType::cases())->value,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'nationality' => fake()->country(),
            'national_id' => fake()->bothify('??######'),
            'source_of_funds' => fake()->randomElement(['Employment income', 'Business proceeds', 'Family trust']),
            'status' => PartyStatus::Active->value,
            'relationship_manager_id' => null,
            'client_id' => null,
        ];
    }
}
