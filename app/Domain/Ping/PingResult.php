<?php

declare(strict_types=1);

namespace App\Domain\Ping;

use App\Domain\Shared\Contracts\Result;
use Carbon\CarbonImmutable;

/**
 * Example Result DTO that locks in the typed-result convention.
 */
final readonly class PingResult implements Result
{
    public function __construct(
        public string $message,
        public CarbonImmutable $respondedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'responded_at' => $this->respondedAt->toIso8601String(),
        ];
    }
}
