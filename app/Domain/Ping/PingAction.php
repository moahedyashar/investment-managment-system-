<?php

declare(strict_types=1);

namespace App\Domain\Ping;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use Carbon\CarbonImmutable;

/**
 * Trivial example Action that exists only to lock in and document the
 * Action -> Result pattern (and to give Phase 0 a real test). It is safe to
 * delete once the codebase has real Actions, but the test guards the contract.
 */
final class PingAction implements Action
{
    use AsAction;

    public function handle(string $message = 'pong'): PingResult
    {
        return new PingResult(
            message: $message,
            respondedAt: CarbonImmutable::now(),
        );
    }
}
