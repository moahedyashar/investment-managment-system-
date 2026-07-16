<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\KycStatus;
use App\Models\Client;
use App\Models\ComplianceCase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplianceCase>
 */
class ComplianceCaseFactory extends Factory
{
    protected $model = ComplianceCase::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'status' => KycStatus::Pending->value,
        ];
    }

    public function inReview(): static
    {
        return $this->state(fn (): array => [
            'status' => KycStatus::InReview->value,
            'submitted_at' => now(),
        ]);
    }
}
