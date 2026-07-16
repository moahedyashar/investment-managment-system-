<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

/**
 * Marker contract for the typed DTOs returned by Actions.
 *
 * Result objects are immutable (`final readonly class`) value objects. They
 * carry the outcome of an Action in an explicit, typed shape — never an
 * associative array passed around by convention. `toArray()` exists only for
 * boundary serialization (API payloads, logging, queued event data).
 */
interface Result
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
