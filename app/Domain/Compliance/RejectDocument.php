<?php

declare(strict_types=1);

namespace App\Domain\Compliance;

use App\Domain\Shared\Concerns\AsAction;
use App\Domain\Shared\Contracts\Action;
use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

/**
 * Rejects a document with a recorded reason.
 */
final class RejectDocument implements Action
{
    use AsAction;

    public function handle(Document $document, User $reviewer, string $reason): Document
    {
        $document->forceFill([
            'status' => DocumentStatus::Rejected,
            'verified_by' => $reviewer->getKey(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        return $document;
    }
}
