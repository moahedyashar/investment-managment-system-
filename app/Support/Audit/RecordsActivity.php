<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Project convention layer over spatie/activitylog.
 *
 * Using this trait (alongside implementing {@see Auditable}) gives a model
 * sensible audit defaults:
 *  - logs only the attributes that actually changed (`logOnlyDirty`),
 *  - never writes empty "nothing changed" entries (`dontSubmitEmptyLogs`),
 *  - uses a stable, snake_cased log name derived from the model,
 *  - records all fillable attributes EXCEPT anything the model flags as
 *    sensitive via the `$auditExcept` property (e.g. national IDs).
 *
 * Override `getActivitylogOptions()` on the model for bespoke behaviour.
 */
trait RecordsActivity
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logExcept($this->auditExcept ?? [])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(Str::snake(class_basename($this)));
    }

    /**
     * Human-readable description for each recorded event.
     */
    public function getDescriptionForEvent(string $eventName): string
    {
        return Str::headline(class_basename($this))." was {$eventName}";
    }
}
