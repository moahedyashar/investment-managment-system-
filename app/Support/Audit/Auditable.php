<?php

declare(strict_types=1);

namespace App\Support\Audit;

/**
 * Opt-in marker for models whose lifecycle (create / update / delete) must be
 * recorded in the immutable audit trail.
 *
 * A model becomes auditable by implementing this interface AND using the
 * {@see RecordsActivity} trait, which supplies the spatie/activitylog wiring
 * and the project's default logging options. Implement
 * `getActivitylogOptions()` on the model to override those defaults (for
 * example to exclude sensitive columns from the diff).
 */
interface Auditable {}
