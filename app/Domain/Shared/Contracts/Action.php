<?php

declare(strict_types=1);

namespace App\Domain\Shared\Contracts;

use App\Domain\Shared\Concerns\AsAction;

/**
 * Marker contract for domain Actions.
 *
 * Conventions every Action in app/Domain MUST follow:
 *  - Lives under app/Domain/<Context>/ and is `final`.
 *  - Exposes exactly one public entry point named `handle(...)`.
 *  - `handle()` returns a typed {@see Result} DTO (or void for pure side effects).
 *  - Holds NO request/response or Filament concerns — it is framework-agnostic
 *    domain logic. Controllers, Livewire components and Filament resources call
 *    it; it never calls them.
 *  - Re-validates the invariants it owns even when an upstream validator already
 *    ran (defense in depth).
 *  - Money-moving Actions additionally run inside a single DB transaction, take
 *    an idempotency key, and lock the balance snapshot they read (see Phase 4).
 *
 * Use the {@see AsAction} trait to gain a static
 * `run()` helper that resolves the Action from the container.
 */
interface Action {}
