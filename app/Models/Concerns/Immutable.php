<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use RuntimeException;

/**
 * Makes a model append-only at the application layer: once created it cannot be
 * updated or deleted. The database enforces the same with a trigger — this is
 * the defense-in-depth counterpart that fails fast in PHP.
 */
trait Immutable
{
    public static function bootImmutable(): void
    {
        static::updating(function ($model): void {
            throw new RuntimeException(class_basename($model).' records are immutable and cannot be updated.');
        });

        static::deleting(function ($model): void {
            throw new RuntimeException(class_basename($model).' records are immutable and cannot be deleted.');
        });
    }
}
