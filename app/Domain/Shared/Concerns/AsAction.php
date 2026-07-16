<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

/**
 * Gives an Action a static `run()` helper that resolves the instance from the
 * service container (so constructor dependencies are injected) and forwards to
 * its `handle()` method.
 *
 * Usage:
 *   $result = DepositFunds::run($command);
 *
 * Equivalent to:
 *   app(DepositFunds::class)->handle($command);
 */
trait AsAction
{
    public static function run(mixed ...$arguments): mixed
    {
        /** @var callable $instance */
        $instance = [app(static::class), 'handle'];

        return $instance(...$arguments);
    }
}
